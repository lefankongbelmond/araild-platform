<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\StockOutage;
use App\Services\Tenant\StockOutageService;
use Illuminate\Http\Request;

/**
 * Ruptures de stock déclarées par les établissements conventionnés (lot P5, 2026-12-14), côté mutuelle.
 * Lecture seule : A, C, B, D, U (aucune donnée de santé).
 */
class StockOutageController extends Controller
{
    public function __construct(private StockOutageService $stock)
    {
    }

    public function index(Request $request)
    {
        abort_unless(StockOutageService::ready(), 404);
        $tab = $request->get('vue') === 'historique' ? 'history' : 'open';
        $data = $this->stock->openByMedicine();
        $history = $tab === 'history'
            ? StockOutage::with('medicine')->where('status', 'resolved')->orderByDesc('ended_on')->paginate(30)->withQueryString() : null;
        if ($history) {
            $data['names'] += $this->stock->providerNames($history->pluck('care_provider_id')->all());
        }

        return view('tenant.stock.index', $data + ['tab' => $tab, 'history' => $history,
            'resolvedCount' => StockOutage::where('status', 'resolved')->count()]);
    }
}
