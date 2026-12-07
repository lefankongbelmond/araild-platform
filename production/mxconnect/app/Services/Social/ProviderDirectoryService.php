<?php

namespace App\Services\Social;

use App\Models\Central\CareProvider;
use App\Models\Central\Mutual;
use App\Models\Provider\ProviderAffiliation;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Annuaire public des établissements de soins (écosystème, phase 5, lot C3a — 2026-12-25).
 *
 * Seuls apparaissent les établissements qui l'ont choisi (care_providers.public_listing), actifs et
 * validés (registration_status ≠ pending). Informations publiques de l'établissement seulement :
 * nom, type, adresse, téléphones, e-mail, horaires, spécialités, agrément, position ; jamais les
 * coordonnées bancaires, le personnel, les documents ni aucune donnée de patient. Les mutuelles
 * affichées sont celles dont la convention est EN PLACE (index provider_affiliations « approved »)
 * et qui ne sont pas suspendues.
 */
class ProviderDirectoryService
{
    public static function ready(): bool
    {
        try {
            return Schema::connection('central')->hasColumn('care_providers', 'public_listing');
        } catch (\Throwable) {
            return false;
        }
    }

    public function query()
    {
        return CareProvider::query()->where('public_listing', true)->where('active', true)
            ->where(fn ($q) => $q->whereNull('registration_status')->orWhere('registration_status', '!=', 'pending'));
    }

    /**
     * Recherche. Les mots-clés sont comparés SANS accents ni majuscules (« echographie » trouve
     * « Échographie ») dans le nom, l'adresse, la ville et les spécialités : le filtrage se fait en PHP
     * (les spécialités sont stockées en JSON, accents échappés) sur au plus 2 000 établissements publics.
     *
     * @param array{q?:string,type?:string,ville?:string} $f
     */
    public function search(array $f)
    {
        $q = $this->query()->with('country');
        if (! empty($f['type']) && array_key_exists($f['type'], CareProvider::TYPES)) {
            $q->where('type', $f['type']);
        }
        if (! empty($f['ville'])) {
            $q->where('locality', 'like', '%' . $this->escape($f['ville']) . '%');
        }
        $rows = $q->withCount(['affiliations as mutuals_count' => fn ($a) => $a->where('status', 'approved')
            ->whereIn('mutual_id', Mutual::where('status', '!=', 'suspended')->select('id'))])
            ->orderBy('name')->limit(2000)->get();

        $words = array_slice(array_values(array_filter(array_map([self::class, 'fold'], preg_split('/\s+/u', trim((string) ($f['q'] ?? ''))) ?: []))), 0, 5);
        if ($words) {
            $rows = $rows->filter(function (CareProvider $p) use ($words) {
                $hay = self::fold(implode(' ', [$p->name, $p->address, $p->locality, implode(' ', (array) ($p->specialties ?? []))]));
                foreach ($words as $w) {
                    if (! str_contains($hay, $w)) {
                        return false;
                    }
                }

                return true;
            })->values();
        }

        $page = LengthAwarePaginator::resolveCurrentPage();

        return (new LengthAwarePaginator($rows->forPage($page, 20)->values(), $rows->count(), 20, $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()]))->withQueryString();
    }

    /** Minuscules sans accents (comparaison des mots-clés). */
    public static function fold(?string $v): string
    {
        return Str::lower(Str::ascii((string) $v));
    }

    public function find(int $id): CareProvider
    {
        abort_unless(self::ready(), 404);

        return $this->query()->with('country')->findOrFail($id);
    }

    /** Mutuelles dont la convention avec l'établissement est en place. */
    public function mutualsFor(CareProvider $p)
    {
        return Mutual::whereIn('id', ProviderAffiliation::where('care_provider_id', $p->id)->where('status', 'approved')->select('mutual_id'))
            ->where('status', '!=', 'suspended')->with('profile')->orderBy('name')->get();
    }

    /** Établissements publics conventionnés avec une mutuelle (page de la mutuelle). */
    public function forMutual(Mutual $m)
    {
        if (! self::ready()) {
            return collect();
        }

        return $this->query()->whereIn('id', ProviderAffiliation::where('mutual_id', $m->id)->where('status', 'approved')->select('care_provider_id'))
            ->orderBy('name')->limit(50)->get();
    }

    /** Villes proposées dans le filtre (établissements publics). */
    public function cities(): array
    {
        return self::ready() ? $this->query()->whereNotNull('locality')->distinct()->orderBy('locality')->limit(200)->pluck('locality')->all() : [];
    }

    private function escape(string $v): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], trim($v));
    }
}
