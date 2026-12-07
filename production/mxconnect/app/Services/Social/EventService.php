<?php

namespace App\Services\Social;

use App\Models\Central\PublicAccount;
use App\Models\Social\EventRegistration;
use App\Models\Social\EventSetting;
use App\Models\Social\Post;
use App\Support\Msg;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Inscription aux événements des mutuelles (écosystème, phase 5, lot C1 — 2026-12-23).
 *
 * Règles :
 *  - seuls les événements PUBLIÉS d'une mutuelle (type « evenement », date fixée, hors démo, hors
 *    groupe) dont la mutuelle a OUVERT les inscriptions acceptent des inscrits ;
 *  - inscription jusqu'à la clôture choisie (sinon jusqu'au début), dans la limite des places ; le
 *    nombre d'inscrits est relu sous verrou du réglage (deux inscriptions simultanées ne dépassent
 *    jamais la capacité) ; une seule inscription par compte, réactivée après une désinscription ;
 *  - le lien de connexion d'un événement en ligne n'est montré qu'aux inscrits (page, agenda, rappel) ;
 *  - l'organisateur voit le NOM des inscrits et leur date d'inscription, rien d'autre ;
 *  - notifications : confirmation et rappel la veille (application + e-mail si le membre l'accepte) ;
 *    aucun paiement, aucune donnée médicale.
 */
class EventService
{
    public const REMIND_HOURS = 24;

    public function __construct(private NotificationService $notifications) {}

    public static function ready(): bool
    {
        try {
            return Schema::connection('central')->hasTable('social_event_settings');
        } catch (\Throwable) {
            return false;
        }
    }

    /** Enregistre les réglages d'inscription d'un événement (back-office de la mutuelle). */
    public function save(Post $post, array $d): ?EventSetting
    {
        if (! self::ready()) {
            return null;
        }
        if ($post->type !== 'evenement') {
            EventSetting::where('post_id', $post->id)->update(['registration_open' => false]);

            return null;
        }
        $format = in_array($d['event_format'] ?? 'in_person', array_keys(EventSetting::FORMATS), true) ? $d['event_format'] : 'in_person';
        $url = trim((string) ($d['event_online_url'] ?? ''));

        return EventSetting::updateOrCreate(['post_id' => $post->id], [
            'format' => $format,
            'online_url' => $format === 'in_person' || $url === '' ? null : $url,
            'registration_open' => (bool) ($d['event_registration'] ?? false),
            'capacity' => ($d['event_capacity'] ?? '') === '' || $d['event_capacity'] === null ? null : max(1, (int) $d['event_capacity']),
            'registration_closes_at' => ($d['event_closes_at'] ?? null) ?: null,
            'ends_at' => ($d['event_ends_at'] ?? null) ?: null,
        ]);
    }

    /** Places prises (inscriptions en cours). */
    public function taken(Post $post): int
    {
        return EventRegistration::where('post_id', $post->id)->where('status', 'registered')->count();
    }

    public function registrationOf(Post $post, ?PublicAccount $account): ?EventRegistration
    {
        return $account ? EventRegistration::where('post_id', $post->id)->where('public_account_id', $account->id)->first() : null;
    }

    /** Motif pour lequel les inscriptions sont fermées (null = ouvertes). */
    public function closedReason(Post $post, ?EventSetting $s = null): ?string
    {
        $s ??= $post->eventSetting;
        if (! $s || ! $s->registration_open || $post->type !== 'evenement' || ! $post->event_starts_at || $post->status !== 'published'
            || ! $post->mutual_id || $post->group_id || $post->is_demo) {
            return __('Les inscriptions ne sont pas ouvertes pour cet événement.');
        }
        if ($post->event_starts_at->lte(now())) {
            return __('Cet événement a déjà commencé.');
        }
        if ($s->registration_closes_at && $s->registration_closes_at->lte(now())) {
            return __('Les inscriptions sont closes.');
        }

        return null;
    }

    public function register(Post $post, PublicAccount $account): EventRegistration
    {
        if ($account->isSuspended()) {
            throw new EventRefusal(__('Votre compte est suspendu.'));
        }

        $r = DB::connection('central')->transaction(function () use ($post, $account) {
            $s = EventSetting::where('post_id', $post->id)->lockForUpdate()->first();
            if ($why = $this->closedReason($post, $s)) {
                throw new EventRefusal($why);
            }
            $existing = EventRegistration::where('post_id', $post->id)->where('public_account_id', $account->id)->lockForUpdate()->first();
            if ($existing && $existing->status === 'registered') {
                throw new EventRefusal(__('Vous êtes déjà inscrit(e) à cet événement.'));
            }
            if ($s->capacity !== null && $this->taken($post) >= $s->capacity) {
                throw new EventRefusal(__('Il n’y a plus de place pour cet événement.'));
            }
            $data = ['status' => 'registered', 'registered_at' => now(), 'cancelled_at' => null, 'reminded_at' => null];

            return $existing ? tap($existing)->update($data) : EventRegistration::create($data + ['post_id' => $post->id, 'public_account_id' => $account->id]);
        });

        $this->notifications->notify($account, 'evenement', Msg::of('Inscription confirmée : :event', ['event' => $this->title($post)]),
            Msg::of('Le :date. :where', ['date' => $post->event_starts_at->format('d/m/Y H:i'), 'where' => $this->where($post)]), route('social.post', $post->id));

        return $r;
    }

    public function cancel(Post $post, PublicAccount $account): void
    {
        if ($post->event_starts_at && $post->event_starts_at->lte(now())) {
            throw new EventRefusal(__('Cet événement a déjà commencé.'));
        }
        $n = EventRegistration::where('post_id', $post->id)->where('public_account_id', $account->id)->where('status', 'registered')
            ->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        if ($n === 0) {
            throw new EventRefusal(__('Vous n’êtes pas inscrit(e) à cet événement.'));
        }
    }

    /**
     * Rappels : événements qui commencent dans les prochaines 24 heures, une seule fois par inscription.
     * Appelé chaque heure par le planificateur (commande social:event-reminders).
     */
    public function remindDue(): int
    {
        if (! self::ready()) {
            return 0;
        }
        $sent = 0;
        $posts = Post::where('type', 'evenement')->where('status', 'published')
            ->whereBetween('event_starts_at', [now(), now()->addHours(self::REMIND_HOURS)])->get();
        foreach ($posts as $post) {
            $regs = EventRegistration::where('post_id', $post->id)->where('status', 'registered')->whereNull('reminded_at')->with('account')->get();
            foreach ($regs as $reg) {
                // Marquage AVANT l'envoi : deux passages simultanés ne rappellent jamais deux fois.
                if (EventRegistration::whereKey($reg->id)->whereNull('reminded_at')->update(['reminded_at' => now()]) === 0) {
                    continue;
                }
                $this->notifications->notify($reg->account, 'evenement', Msg::of('Rappel : :event', ['event' => $this->title($post)]),
                    Msg::of('Le :date. :where', ['date' => $post->event_starts_at->format('d/m/Y H:i'), 'where' => $this->where($post)]), route('social.post', $post->id));
                $sent++;
            }
        }

        return $sent;
    }

    /** Fichier d'agenda (iCalendar) ; le lien en ligne n'y figure que pour un inscrit. */
    public function ics(Post $post, bool $withLink): string
    {
        $s = $post->eventSetting;
        $start = $post->event_starts_at->copy()->utc();
        $end = ($s?->ends_at && $s->ends_at->gt($post->event_starts_at) ? $s->ends_at->copy() : $post->event_starts_at->copy()->addHours(2))->utc();
        $esc = fn (string $v) => str_replace(["\\", ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $v);
        $desc = Str::limit(trim((string) $post->body), 900);
        if ($withLink && $s?->online_url) {
            $desc .= "\n\n" . __('Lien de connexion : :url', ['url' => $s->online_url]);
        }
        $desc .= "\n\n" . route('social.post', $post->id);
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//MX-CONNECT//Evenements//FR', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'BEGIN:VEVENT',
            'UID:evenement-' . $post->id . '@' . (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'mx-connect'),
            'DTSTAMP:' . now()->utc()->format('Ymd\THis\Z'), 'DTSTART:' . $start->format('Ymd\THis\Z'), 'DTEND:' . $end->format('Ymd\THis\Z'),
            'SUMMARY:' . $esc($this->title($post)), 'DESCRIPTION:' . $esc($desc)];
        if ($post->event_location) {
            $lines[] = 'LOCATION:' . $esc($post->event_location);
        }
        $lines[] = 'ORGANIZER;CN=' . $esc($post->authorName()) . ':MAILTO:no-reply@' . (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'mx-connect.com');
        array_push($lines, 'END:VEVENT', 'END:VCALENDAR');
        // Lignes de 75 octets au plus (RFC 5545).
        $out = [];
        foreach ($lines as $l) {
            while (strlen($l) > 75) {
                $cut = 75;
                while ($cut > 0 && (ord($l[$cut]) & 0xC0) === 0x80) {
                    $cut--;
                }
                $out[] = substr($l, 0, $cut);
                $l = ' ' . substr($l, $cut);
            }
            $out[] = $l;
        }

        return implode("\r\n", $out) . "\r\n";
    }

    /** Titre court d'un événement : première ligne du texte. */
    public function title(Post $post): string
    {
        $first = trim((string) strtok(trim((string) $post->body), "\n"));

        return Str::limit($first !== '' ? $first : __('Événement de :name', ['name' => $post->authorName()]), 80);
    }

    private function where(Post $post): string
    {
        $s = $post->eventSetting;
        $parts = array_filter([$post->event_location, $s?->isOnline() ? __('En ligne') : null]);

        return $parts ? implode(' · ', $parts) : '';
    }

    /** Événements à venir auxquels le compte est inscrit. */
    public function upcomingFor(PublicAccount $account)
    {
        return Post::whereIn('id', EventRegistration::where('public_account_id', $account->id)->where('status', 'registered')->select('post_id'))
            ->where('type', 'evenement')->where('event_starts_at', '>=', now()->subHours(6))->with('mutual.profile', 'eventSetting')
            ->orderBy('event_starts_at')->get();
    }

    /** Inscrits d'un événement (organisateur) : nom et date d'inscription seulement. */
    public function attendees(Post $post)
    {
        return EventRegistration::where('post_id', $post->id)->with('account')
            ->orderByRaw("case when status = 'registered' then 0 else 1 end")->orderBy('registered_at')->get();
    }
}
