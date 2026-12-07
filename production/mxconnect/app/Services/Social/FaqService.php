<?php

namespace App\Services\Social;

use App\Models\Social\FaqEntry;
use Illuminate\Support\Facades\Schema;

/** Questions fréquentes des mutuelles (lot C2, 2026-12-24) : recherche publique pour le centre d'aide. */
class FaqService
{
    public static function ready(): bool
    {
        try {
            return Schema::connection('central')->hasTable('social_faq_entries');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Questions publiées des mutuelles visibles sur le réseau (non suspendues, hors pages de membres et
     * démonstrations — mêmes règles que la page publique de la mutuelle) qui
     * contiennent tous les mots cherchés (question ou réponse). 30 résultats au plus.
     */
    public function search(string $q)
    {
        $words = array_values(array_filter(preg_split('/\s+/u', mb_strtolower(trim($q))) ?: [], fn ($w) => mb_strlen($w) >= 2));
        if (! self::ready() || $words === []) {
            return collect();
        }
        $query = FaqEntry::query()->where('published', true)
            ->whereHas('mutual', fn ($m) => $m->where('status', '!=', 'suspended'))
            ->whereDoesntHave('mutual.profile', fn ($p) => $p->where('is_demo', true)->orWhereNotNull('owner_account_id'))
            ->with('mutual.profile');
        foreach (array_slice($words, 0, 6) as $w) {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $w) . '%';
            $query->where(fn ($x) => $x->where('question', 'like', $like)->orWhere('answer', 'like', $like));
        }

        return $query->orderBy('mutual_id')->orderBy('position')->limit(30)->get();
    }
}
