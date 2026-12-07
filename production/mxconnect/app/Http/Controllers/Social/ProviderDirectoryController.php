<?php

namespace App\Http\Controllers\Social;

use App\Http\Controllers\Controller;
use App\Models\Central\CareProvider;
use App\Services\Social\ProviderDirectoryService;
use Illuminate\Http\Request;

/** Annuaire public des établissements de soins (lot C3a, 2026-12-25). Consultation libre. */
class ProviderDirectoryController extends Controller
{
    public function __construct(private ProviderDirectoryService $dir) {}

    public function index(Request $request)
    {
        abort_unless(ProviderDirectoryService::ready(), 404);
        $f = ['q' => mb_substr(trim((string) $request->query('q', '')), 0, 80), 'type' => (string) $request->query('type', ''),
            'ville' => mb_substr(trim((string) $request->query('ville', '')), 0, 80)];

        return view('social.providers.index', ['providers' => $this->dir->search($f), 'f' => $f, 'cities' => $this->dir->cities(), 'types' => CareProvider::TYPES]);
    }

    public function show(int $provider)
    {
        $p = $this->dir->find($provider);

        return view('social.providers.show', ['p' => $p, 'mutuals' => $this->dir->mutualsFor($p)]);
    }
}
