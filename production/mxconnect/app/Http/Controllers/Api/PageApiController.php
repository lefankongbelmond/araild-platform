<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\PageApiAuth;
use App\Models\Central\Mutual;
use App\Models\Social\PageApiToken;
use App\Models\Social\ScheduledPost;
use App\Services\Social\EditorialRefusal;
use App\Services\Social\EditorialService;
use App\Support\PageApi;
use Illuminate\Http\Request;

/**
 * Lot N3 : API de publication d'une page (REST pour ChatGPT, MCP pour Claude). Même service que le planning
 * éditorial du back-office : mêmes limites, même validation humaine par défaut.
 */
class PageApiController extends Controller
{
    public function __construct(private EditorialService $svc) {}

    public function openapi()
    {
        return response()->json(PageApi::spec(), 200, ['Cache-Control' => 'public, max-age=300'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function me(Request $request)
    {
        return response()->json($this->pageInfo($request), 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function index(Request $request)
    {
        return response()->json(['data' => $this->list($request, (string) $request->query('status', ''))], 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function store(Request $request)
    {
        try {
            $sp = $this->svc->schedule($this->page($request), ['body' => $request->input('body'), 'publish_at' => $request->input('publish_at'),
                'visibility' => $request->input('visibility'), 'ai_assisted' => true, 'image_urls' => $this->urls($request->input('image_urls'))],
                'api', $this->token($request), $this->token($request)->name);
        } catch (EditorialRefusal $e) {
            return PageApiAuth::error('refused', $e->getMessage(), 422);
        }

        return response()->json(EditorialService::present($sp), 201, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function destroy(Request $request, int $id)
    {
        $sp = ScheduledPost::where('mutual_id', $this->page($request)->id)->find($id);
        if (! $sp) {
            return PageApiAuth::error('not_found', __('Publication introuvable.'), 404);
        }
        try {
            $this->svc->cancel($sp, $this->token($request)->name);
        } catch (EditorialRefusal $e) {
            return PageApiAuth::error('refused', $e->getMessage(), 422);
        }

        return response()->json(EditorialService::present($sp->fresh()), 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Serveur MCP (« Streamable HTTP », sans état) : initialize, ping, tools/list, tools/call.
     * Réponses en JSON simple ; les notifications du client reçoivent 202 sans contenu.
     */
    public function mcp(Request $request)
    {
        if ($request->isMethod('GET')) {
            return response('', 405, ['Allow' => 'POST']);
        }
        $msg = json_decode($request->getContent(), true);
        if (! is_array($msg)) {
            return $this->rpcError(null, -32700, 'Parse error');
        }
        if (array_is_list($msg)) {   // lot de messages (anciennes versions du protocole)
            $out = array_values(array_filter(array_map(fn ($m) => is_array($m) ? $this->rpc($request, $m) : null, $msg)));

            return $out ? response()->json($out, 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : response('', 202);
        }
        $res = $this->rpc($request, $msg);

        return $res === null ? response('', 202) : response()->json($res, 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function rpc(Request $request, array $m): ?array
    {
        $id = $m['id'] ?? null;
        $method = (string) ($m['method'] ?? '');
        if (! array_key_exists('id', $m)) {
            return null;   // notification (ex. notifications/initialized) : pas de réponse
        }
        $ok = fn (array $result) => ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
        $err = fn (int $code, string $text) => ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $text]];

        switch ($method) {
            case 'initialize':
                $asked = (string) ($m['params']['protocolVersion'] ?? '');
                return $ok([
                    'protocolVersion' => in_array($asked, PageApi::MCP_PROTOCOLS, true) ? $asked : PageApi::MCP_PROTOCOLS[1],
                    'capabilities' => ['tools' => ['listChanged' => false]],
                    'serverInfo' => ['name' => 'mx-connect-page', 'title' => 'MX-CONNECT — publication de la page', 'version' => '1.0.0'],
                    'instructions' => 'Outils pour programmer des publications sur la page MX-CONNECT « ' . $this->page($request)->name
                        . ' ». Lisez d’abord informations_page. Jamais de donnée médicale ni de nom d’adhérent. Les publications sont relues par la mutuelle avant leur mise en ligne.',
                ]);
            case 'ping':
                return $ok([]);
            case 'tools/list':
                $tools = [];
                foreach (PageApi::tools() as $name => [$desc, $schema]) {
                    $tools[] = ['name' => $name, 'description' => $desc, 'inputSchema' => $schema];
                }
                return $ok(['tools' => $tools]);
            case 'tools/call':
                $name = (string) ($m['params']['name'] ?? '');
                $args = (array) ($m['params']['arguments'] ?? []);
                if (! array_key_exists($name, PageApi::tools())) {
                    return $err(-32602, 'Unknown tool: ' . $name);
                }
                try {
                    $data = $this->callTool($request, $name, $args);
                } catch (EditorialRefusal $e) {
                    return $ok(['content' => [['type' => 'text', 'text' => $e->getMessage()]], 'isError' => true]);
                }
                return $ok(['content' => [['type' => 'text', 'text' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)]],
                    'structuredContent' => $data, 'isError' => false]);
            default:
                return $err(-32601, 'Method not found: ' . $method);
        }
    }

    private function callTool(Request $request, string $name, array $a): array
    {
        $page = $this->page($request);
        $token = $this->token($request);

        return match ($name) {
            'informations_page' => $this->pageInfo($request),
            'lister_planning' => ['publications' => $this->list($request, (string) ($a['statut'] ?? ''))],
            'planifier_publication' => EditorialService::present($this->svc->schedule($page, ['body' => $a['texte'] ?? '', 'publish_at' => $a['date_heure'] ?? null,
                'visibility' => $a['visibilite'] ?? 'public', 'ai_assisted' => true, 'image_urls' => $this->urls($a['images'] ?? null)], 'api', $token, $token->name)),
            'annuler_publication' => (function () use ($page, $token, $a) {
                $sp = ScheduledPost::where('mutual_id', $page->id)->find((int) ($a['id'] ?? 0));
                if (! $sp) {
                    throw new EditorialRefusal(__('Publication introuvable.'));
                }
                $this->svc->cancel($sp, $token->name);

                return EditorialService::present($sp->fresh());
            })(),
        };
    }

    /** Adresses de photos proposées par l'assistant : une liste de chaînes, sinon rien (le service contrôle le nombre). */
    private function urls(mixed $v): array
    {
        if (is_string($v)) {
            $v = [$v];
        }

        return is_array($v) ? array_values(array_filter($v, 'is_string')) : [];
    }

    private function pageInfo(Request $request): array
    {
        $page = $this->page($request);
        $token = $this->token($request);

        $member = EditorialService::isMemberPage($page);
        $rules = ['Aucune donnée médicale ni information sur la santé d’une personne.', 'Aucun nom d’adhérent.',
            'Au plus ' . EditorialService::MAX_BODY . ' caractères.', 'Au plus ' . EditorialService::API_PER_DAY . ' propositions par jour.',
            'Au plus ' . EditorialService::MAX_IMAGES . ' photos par publication : adresses https publiques d’images JPEG, PNG, WebP ou GIF de 5 Mo au plus ; jamais de patient, de soin ni de document médical.',
            'Date au moins ' . EditorialService::MIN_LEAD_MINUTES . ' minutes dans le futur, au plus ' . EditorialService::MAX_AHEAD_DAYS . ' jours.'];
        if ($member && ($limit = \App\Services\Social\SpamGuard::setting('spam_posts_per_day')) > 0) {
            $rules[] = 'Au plus ' . $limit . ' publications programmées par jour de publication pour cette page.';
        }

        return [
            'page' => ['name' => $page->name, 'kind' => $member ? 'member_page' : 'mutual', 'tagline' => $page->profile?->tagline,
                'description' => $page->profile?->description, 'coverage_zone' => $page->profile?->coverage_zone,
                'url' => rtrim((string) config('app.url'), '/') . '/mutuelles/' . $page->slug],
            'review' => $token->requires_review ? 'Chaque publication proposée est relue et validée par un gestionnaire de la page avant sa mise en ligne.'
                : 'Les publications programmées sont mises en ligne à l’heure prévue sans relecture.',
            'rules' => $rules,
            'timezone' => config('app.timezone'),
            'token_expires_at' => $token->expires_at->toIso8601String(),
        ];
    }

    private function list(Request $request, string $status): array
    {
        return ScheduledPost::where('mutual_id', $this->page($request)->id)
            ->when(array_key_exists($status, ScheduledPost::STATUSES), fn ($q) => $q->where('status', $status))
            ->orderByDesc('publish_at')->limit(100)->get()->map(fn ($sp) => EditorialService::present($sp))->all();
    }

    private function page(Request $request): Mutual
    {
        return $request->attributes->get('page_api_page');
    }

    private function token(Request $request): PageApiToken
    {
        return $request->attributes->get('page_api_token');
    }

    private function rpcError($id, int $code, string $message)
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]], 200);
    }
}
