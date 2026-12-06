<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Central\AccountLink;
use App\Services\OrganizationRefusal;
use App\Services\Social\MemberPortalService;
use App\Services\SpaceService;
use App\Support\ProductCatalog;
use Illuminate\Http\Request;

/**
 * « Mes espaces » (écosystème, phase 2, lot S4 — 2026-12-09), sur le domaine central.
 * Ouvert à tous : chacun ne voit que ses propres sessions et, avec son compte personnel, ses liens.
 */
class SpacesController extends Controller
{
    public function __construct(private SpaceService $spaces)
    {
    }

    public function index()
    {
        $me = auth('member')->user();
        $open = $this->spaces->openSessions();
        $links = $me ? $this->spaces->links($me) : collect();
        $linked = $links->map(fn ($l) => $l->kind . ':' . $l->target_id)->all();
        // Espaces ouverts maintenant, pas encore reliés au compte personnel.
        $linkable = $me ? array_values(array_filter($open, fn ($s) => in_array($s['kind'], ['network', 'provider', 'organization'], true)
            && ! in_array($s['kind'] . ':' . $s['id'], $linked, true))) : [];

        return view('spaces.index', [
            'me' => $me,
            'open' => $open,
            'links' => $links->map(fn ($l) => ['link' => $l, 'url' => $this->spaces->openUrl($l)]),
            'linkable' => $linkable,
            'adhesions' => $me ? app(MemberPortalService::class)->links($me) : collect(),
            'products' => ProductCatalog::PRODUCTS,
        ]);
    }

    public function link(Request $request)
    {
        $data = $request->validate(['kind' => ['required', 'in:network,provider,organization']]);
        try {
            $l = $this->spaces->linkOpenSession($request->user('member'), $data['kind']);
        } catch (OrganizationRefusal $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('spaces.index')->with('success', __('Espace relié à votre compte personnel : :label.', ['label' => $l->label]));
    }

    /** Lien venu du back-office d'une mutuelle : confirmation (aucune écriture sur un GET). */
    public function confirm(string $token)
    {
        $t = $this->spaces->findToken($token);

        return view('spaces.confirm', ['token' => $t ? $token : null, 't' => $t]);
    }

    public function accept(Request $request, string $token)
    {
        try {
            $l = $this->spaces->acceptToken($request->user('member'), $token);
        } catch (OrganizationRefusal $e) {
            return redirect()->route('spaces.index')->with('error', $e->getMessage());
        }

        return redirect()->route('spaces.index')->with('success', __('Espace relié à votre compte personnel : :label.', ['label' => $l->label]));
    }

    public function unlink(Request $request, int $link)
    {
        $this->spaces->unlink($request->user('member'), $link);

        return back()->with('success', __('Lien retiré. Le compte de cet espace n’est pas touché.'));
    }

    public function open(Request $request, int $link)
    {
        $l = AccountLink::with('mutual')->where('public_account_id', $request->user('member')->id)->findOrFail($link);
        $l->forceFill(['last_opened_at' => now()])->save();

        return redirect()->away($this->spaces->openUrl($l));
    }
}
