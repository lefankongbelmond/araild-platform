<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Central\CamPayTransaction;
use App\Models\Central\PaymentGatewaySetting;
use App\Payments\CamPay\CamPayException;
use App\Payments\CamPay\CamPayService;
use Illuminate\Http\Request;

/**
 * Réglages et suivi de CamPay (VERSION 2026.12.31). Identifiants enregistrés CHIFFRÉS en base (jamais dans le
 * ZIP ni réaffichés) ; modification réservée au super-administrateur (matrice NetworkAccess).
 */
class CamPayController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('network-route');
        $ready = CamPayService::tableReady();
        $status = array_key_exists((string) $request->get('statut'), CamPayTransaction::STATUSES) ? $request->get('statut') : null;

        return view('network.payments.campay', [
            'ready' => $ready, 's' => CamPayService::settings(),
            'transactions' => $ready ? CamPayTransaction::when($status, fn ($q) => $q->where('status', $status))->latest('id')->paginate(40)->withQueryString() : null,
            'status' => $status, 'webhook' => route('payments.campay.notify'),
            'canEdit' => \App\Support\NetworkAccess::can($request->user('network'), 'network.payments.campay.update'),
        ]);
    }

    public function update(Request $request)
    {
        $this->authorize('network-route');
        abort_unless(CamPayService::tableReady(), 404);
        $d = $request->validate([
            'mode' => ['required', 'in:demo,live'],
            'app_username' => ['nullable', 'string', 'max:190'], 'app_password' => ['nullable', 'string', 'max:190'],
            'forget' => ['nullable', 'boolean'],
        ]);
        $s = PaymentGatewaySetting::firstOrNew(['gateway' => 'campay']);
        $who = $request->user('network')?->name;
        $changes = [];
        if ($request->boolean('forget')) {
            $s->app_username = null; $s->app_password = null; $changes[] = 'credentials_removed';
        } elseif (filled($d['app_username'] ?? null) || filled($d['app_password'] ?? null)) {
            if (blank($d['app_username'] ?? null) || blank($d['app_password'] ?? null)) {
                return back()->withErrors(['app_password' => __('Saisissez le nom d’utilisateur ET le mot de passe de l’application CamPay.')]);
            }
            $s->app_username = trim($d['app_username']); $s->app_password = $d['app_password']; $changes[] = 'credentials_set';
        }
        if ($s->mode !== $d['mode']) {
            $changes[] = 'mode_' . $d['mode'];
        }
        $s->mode = $d['mode'];
        foreach (['billing_enabled', 'boosters_enabled', 'payouts_enabled'] as $k) {
            if ((bool) $s->{$k} !== $request->boolean($k)) {
                $changes[] = $k . ($request->boolean($k) ? '_on' : '_off');
            }
            $s->{$k} = $request->boolean($k);
        }
        $s->updated_by_name = $who;
        if ($changes) {
            $s->log(implode(',', $changes), $who);
        }
        $s->save();

        return back()->with('success', __('Réglages CamPay enregistrés.'));
    }

    /** Essai réel : jeton + solde du compte CamPay. Aucun argent ne bouge. */
    public function test(Request $request, CamPayService $svc)
    {
        $this->authorize('network-route');
        try {
            $svc->client()->token(true);
            $b = $svc->client()->balance();
        } catch (CamPayException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Connexion CamPay réussie. Solde : :total XAF (MTN :mtn, Orange :orange).', [
            'total' => \App\Support\Locales::number((int) ($b['total_balance'] ?? 0)), 'mtn' => \App\Support\Locales::number((int) ($b['mtn_balance'] ?? 0)),
            'orange' => \App\Support\Locales::number((int) ($b['orange_balance'] ?? 0))]));
    }

    public function sync(Request $request, CamPayService $svc)
    {
        $this->authorize('network-route');
        if ($id = $request->integer('transaction')) {
            $svc->refresh(CamPayTransaction::findOrFail($id));

            return back()->with('success', __('Transaction relue auprès de CamPay.'));
        }

        return back()->with('success', __('Transactions en attente relues : :n.', ['n' => $svc->syncPending(100)]));
    }
}
