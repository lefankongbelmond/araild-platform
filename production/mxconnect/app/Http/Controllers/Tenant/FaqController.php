<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Social\FaqEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Questions fréquentes publiques de la mutuelle (lot C2, 2026-12-24), lues sur sa page du réseau
 * social et dans le centre d'aide. Droits : ceux de « Réseau social » (administrateur, community
 * manager). Réponses générales seulement : la case « aucune donnée personnelle ni médicale » est
 * obligatoire à chaque enregistrement.
 */
class FaqController extends Controller
{
    public function index()
    {
        return view('tenant.social.faq', ['entries' => $this->entries()->get(), 'edit' => null, 'max' => FaqEntry::MAX_PER_MUTUAL,
            'publicUrl' => rtrim((string) config('app.url'), '/') . '/mutuelles/' . tenant('slug') . '?onglet=questions']);
    }

    public function store(Request $request)
    {
        $d = $this->validated($request);
        if ($this->entries()->count() >= FaqEntry::MAX_PER_MUTUAL) {
            return back()->withInput()->with('error', __('Vous avez atteint le maximum de :n questions.', ['n' => FaqEntry::MAX_PER_MUTUAL]));
        }
        FaqEntry::create($d + ['mutual_id' => tenant('id'), 'position' => (int) $this->entries()->max('position') + 1, 'updated_by' => $request->user()->id]);

        return redirect()->route('social-presence.faq.index')->with('success', __('Question enregistrée.'));
    }

    public function edit(int $entry)
    {
        return view('tenant.social.faq', ['entries' => $this->entries()->get(), 'edit' => $this->find($entry), 'max' => FaqEntry::MAX_PER_MUTUAL,
            'publicUrl' => rtrim((string) config('app.url'), '/') . '/mutuelles/' . tenant('slug') . '?onglet=questions']);
    }

    public function update(Request $request, int $entry)
    {
        $this->find($entry)->update($this->validated($request) + ['updated_by' => $request->user()->id]);

        return redirect()->route('social-presence.faq.index')->with('success', __('Question mise à jour.'));
    }

    public function destroy(int $entry)
    {
        $this->find($entry)->delete();

        return back()->with('success', __('Question supprimée.'));
    }

    /** Monter ou descendre une question (échange avec sa voisine). */
    public function move(Request $request, int $entry)
    {
        $e = $this->find($entry);
        $up = $request->input('direction') === 'up';
        DB::connection('central')->transaction(function () use ($e, $up) {
            $list = $this->entries()->lockForUpdate()->get()->values();
            $i = $list->search(fn ($x) => $x->id === $e->id);
            $j = $up ? $i - 1 : $i + 1;
            if ($i === false || $j < 0 || $j >= $list->count()) {
                return;
            }
            // Positions renumérotées (0, 1, 2…) puis échange des deux voisines.
            $ids = $list->pluck('id')->all();
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $pos => $id) {
                FaqEntry::whereKey($id)->update(['position' => $pos]);
            }
        });

        return back();
    }

    private function entries()
    {
        return FaqEntry::where('mutual_id', tenant('id'))->orderBy('position')->orderBy('id');
    }

    private function find(int $id): FaqEntry
    {
        return FaqEntry::where('mutual_id', tenant('id'))->findOrFail($id);   // jamais la question d'une autre mutuelle
    }

    private function validated(Request $request): array
    {
        $d = $request->validate([
            'topic' => ['required', Rule::in(array_keys(FaqEntry::TOPICS))],
            'question' => ['required', 'string', 'min:5', 'max:200'],
            'answer' => ['required', 'string', 'min:5', 'max:3000'],
            'published' => ['nullable', 'boolean'],
            'privacy_ack' => ['accepted'],
        ], ['privacy_ack.accepted' => __('Confirmez que la réponse ne contient aucune donnée personnelle ni médicale.')]);

        return ['topic' => $d['topic'], 'question' => trim($d['question']), 'answer' => \App\Support\SocialText::normalize(trim($d['answer'])),
            'published' => (bool) ($d['published'] ?? false)];
    }
}
