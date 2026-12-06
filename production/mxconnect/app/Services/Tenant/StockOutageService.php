<?php

namespace App\Services\Tenant;

use App\Models\Central\CareProvider;
use App\Models\Tenant\Medicine;
use App\Models\Tenant\ProviderConvention;
use App\Models\Tenant\StockOutage;
use App\Models\Tenant\User;
use App\Services\AccountingRefusal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ruptures de stock (écosystème, phase 3, lot P5 — 2026-12-14).
 *
 * Déclarées par l'établissement (portail) sur un médicament de la liste de la mutuelle : début ni futur
 * ni à plus de 30 jours, UNE rupture en cours par établissement et par médicament, retour prévu
 * facultatif (≥ début), fin = retour en stock (≥ début, pas future). La mutuelle voit les ruptures en
 * cours par médicament et la part des pharmacies conventionnées touchées. Rien n'est jamais supprimé.
 * Refus = AccountingRefusal.
 */
class StockOutageService
{
    public const BACKDATE_DAYS = 30;

    public static function ready(): bool
    {
        return Schema::hasTable('stock_outages');
    }

    public function declare(int $providerId, int $medicineId, array $d, User $by): StockOutage
    {
        $medicine = Medicine::find($medicineId);
        if (! $medicine) {
            throw new AccountingRefusal(__('Médicament inconnu.'));
        }
        $start = Carbon::parse($d['started_on'])->startOfDay();
        if ($start->gt(Carbon::today())) {
            throw new AccountingRefusal(__('Le début de la rupture ne peut pas être dans le futur.'));
        }
        if ($start->lt(Carbon::today()->subDays(self::BACKDATE_DAYS))) {
            throw new AccountingRefusal(__('Le début de la rupture ne peut pas remonter à plus de 30 jours.'));
        }
        $expected = ! empty($d['expected_on']) ? Carbon::parse($d['expected_on'])->startOfDay() : null;
        if ($expected && $expected->lt($start)) {
            throw new AccountingRefusal(__('Le retour prévu ne peut pas précéder le début de la rupture.'));
        }

        return DB::transaction(function () use ($providerId, $medicine, $start, $expected, $d, $by) {
            Medicine::whereKey($medicine->id)->lockForUpdate()->first();
            if (StockOutage::where('care_provider_id', $providerId)->where('medicine_id', $medicine->id)->where('status', 'open')->exists()) {
                throw new AccountingRefusal(__('Une rupture est déjà en cours pour ce médicament dans votre établissement.'));
            }

            return StockOutage::create([
                'care_provider_id' => $providerId, 'medicine_id' => $medicine->id, 'started_on' => $start->toDateString(),
                'expected_on' => $expected?->toDateString(), 'status' => 'open',
                'note' => isset($d['note']) && trim((string) $d['note']) !== '' ? mb_substr(trim((string) $d['note']), 0, 200) : null,
                'declared_by' => $by->id,
            ]);
        });
    }

    public function updateExpected(StockOutage $o, ?string $date): StockOutage
    {
        if ($o->status !== 'open') {
            throw new AccountingRefusal(__('Cette rupture est terminée.'));
        }
        $expected = $date ? Carbon::parse($date)->startOfDay() : null;
        if ($expected && $expected->lt($o->started_on)) {
            throw new AccountingRefusal(__('Le retour prévu ne peut pas précéder le début de la rupture.'));
        }
        $o->update(['expected_on' => $expected?->toDateString()]);

        return $o;
    }

    public function resolve(StockOutage $o, string $date, User $by): StockOutage
    {
        return DB::transaction(function () use ($o, $date, $by) {
            $s = StockOutage::whereKey($o->id)->lockForUpdate()->firstOrFail();
            if ($s->status !== 'open') {
                throw new AccountingRefusal(__('Cette rupture est terminée.'));
            }
            $end = Carbon::parse($date)->startOfDay();
            if ($end->gt(Carbon::today())) {
                throw new AccountingRefusal(__('Le retour en stock ne peut pas être dans le futur.'));
            }
            if ($end->lt($s->started_on)) {
                throw new AccountingRefusal(__('Le retour en stock ne peut pas précéder le début de la rupture.'));
            }
            $s->update(['ended_on' => $end->toDateString(), 'status' => 'resolved', 'resolved_by' => $by->id]);

            return $s;
        });
    }

    /** Le médicament était-il déclaré en rupture par cet établissement à cette date ? */
    public static function wasOut(int $providerId, int $medicineId, string $date): bool
    {
        if (! self::ready()) {
            return false;
        }

        return StockOutage::where('care_provider_id', $providerId)->where('medicine_id', $medicineId)
            ->whereDate('started_on', '<=', $date)
            ->where(fn ($w) => $w->whereNull('ended_on')->orWhereDate('ended_on', '>', $date))
            ->exists();
    }

    /**
     * Vue de la mutuelle : ruptures en cours regroupées par médicament, avec le nombre de pharmacies
     * conventionnées ACTIVES (type « pharmacie » du registre central) pour situer l'ampleur.
     */
    public function openByMedicine(): array
    {
        $open = StockOutage::with('medicine')->where('status', 'open')->orderBy('started_on')->get();
        $names = $this->providerNames($open->pluck('care_provider_id')->all());
        $activeIds = ProviderConvention::where('active', true)->pluck('care_provider_id')->all();
        $pharmacies = $activeIds === [] ? 0 : CareProvider::on('central')->whereIn('id', $activeIds)->where('type', 'pharmacy')->count();

        return [
            'groups' => $open->groupBy('medicine_id')->map(fn (Collection $rows) => (object) [
                'medicine' => $rows->first()->medicine, 'rows' => $rows, 'count' => $rows->pluck('care_provider_id')->unique()->count(),
            ])->sortByDesc('count')->values(),
            'names' => $names,
            'pharmacies' => $pharmacies,
        ];
    }

    public function providerNames(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids)));

        return $ids === [] ? [] : CareProvider::on('central')->whereIn('id', $ids)->pluck('name', 'id')->all();
    }
}
