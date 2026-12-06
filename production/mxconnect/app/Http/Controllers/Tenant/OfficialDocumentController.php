<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\OfficialDocument;
use App\Services\AccountingRefusal;
use App\Services\Tenant\GovernanceService;
use App\Support\TenantAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Documents officiels de la mutuelle, versionnés (écosystème, phase 3, lot P2 — 2026-12-11).
 * Lecture et téléchargement : tout le personnel ; dépôt : administrateur.
 */
class OfficialDocumentController extends Controller
{
    public function __construct(private GovernanceService $gov)
    {
    }

    public function index(Request $request)
    {
        abort_unless(GovernanceService::ready(), 404);
        $archived = $request->boolean('archives');

        return view('tenant.official-docs.index', [
            'docs' => OfficialDocument::where('status', $archived ? 'archived' : 'current')->orderBy('category')->orderBy('title')->get()->groupBy('category'),
            'archived' => $archived,
            'replace' => $request->integer('remplacer') ? OfficialDocument::where('status', 'current')->find($request->integer('remplacer')) : null,
            'canEdit' => TenantAccess::can('official-docs.store'),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(GovernanceService::ready(), 404);
        $replaces = $request->filled('replaces_id') ? OfficialDocument::findOrFail((int) $request->input('replaces_id')) : null;
        $d = $request->validate([
            'category' => [$replaces ? 'nullable' : 'required', Rule::in(array_keys(OfficialDocument::CATEGORIES))],
            'title' => [$replaces ? 'nullable' : 'required', 'string', 'max:200'],
            'version_label' => ['nullable', 'string', 'max:40'], 'effective_on' => ['nullable', 'date'],
            'file' => ['required', 'file', 'max:' . GovernanceService::MAX_KB, 'mimetypes:application/pdf,application/x-pdf'],
        ], [
            'file.max' => __('Le fichier ne doit pas dépasser 10 Mo.'), 'file.mimetypes' => __('Le fichier doit être un PDF.'),
            'file.uploaded' => __('Le fichier n’a pas pu être envoyé (trop lourd ?). 10 Mo au plus.'),
        ]);
        try {
            $doc = $this->gov->storeDocument($d, $request->file('file'), $request->user(), $replaces);
        } catch (AccountingRefusal $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('official-docs.index')->with('success', $replaces
            ? __('Nouvelle version de « :title » enregistrée ; la précédente est archivée.', ['title' => $doc->title])
            : __('Document « :title » enregistré.', ['title' => $doc->title]));
    }

    public function download(int $document)
    {
        abort_unless(GovernanceService::ready(), 404);
        $doc = OfficialDocument::findOrFail($document);

        return $this->gov->download($doc->file_path, $doc->title . ($doc->version_label ? '-' . $doc->version_label : ''));
    }
}
