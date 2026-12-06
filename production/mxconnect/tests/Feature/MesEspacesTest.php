<?php

/*
 * Écosystème, phase 2, lot S4 (2026-12-09) : « Mes espaces ». Liens confirmés entre le compte
 * personnel et les autres espaces, sans fusion de comptes et sans partage d'accès.
 * VRAIE base de mutuelle (ou tables préfixées) pour le personnel d'une mutuelle.
 */

use App\Models\Central\AccountLink;
use App\Models\Central\AccountLinkToken;
use App\Models\Central\NetworkUser;
use Spatie\Permission\Models\Role;

function spacesNetUser(): NetworkUser
{
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    Role::findOrCreate('moderator', 'network');
    $u = NetworkUser::factory()->create(['mfa_enabled' => true]);
    $u->assignRole('moderator');

    return $u;
}

beforeEach(function () {
    $this->c = rtrim((string) config('app.url'), '/');
});

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

it('montre une invitation à se connecter à qui n’a aucun espace ouvert', function () {
    $this->get($this->c . '/mes-espaces')->assertOk()->assertSee('Vous n’êtes connecté à aucun espace');
    $this->post($this->c . '/mes-espaces/relier', ['kind' => 'network'])->assertRedirect($this->c . '/compte/connexion');
});

it('relie l’espace réseau ouvert en même temps, puis l’ouvre et le retire, sans rien partager', function () {
    $c = $this->c;
    $me = account('Awa');
    $net = spacesNetUser();
    $both = fn () => test()->actingAs($me, 'member')->actingAs($net->fresh(), 'network')->withSession(['mfa_passed' => true]);

    $both()->get($c . '/mes-espaces')->assertOk()->assertSee('Ouverts dans ce navigateur')->assertSee('Relier à mon compte personnel');
    $both()->post($c . '/mes-espaces/relier', ['kind' => 'network'])->assertRedirect($c . '/mes-espaces');
    $link = AccountLink::firstOrFail();
    expect($link->public_account_id)->toBe($me->id)->and($link->kind)->toBe('network')->and($link->target_id)->toBe($net->id);
    // Pas de doublon.
    $both()->post($c . '/mes-espaces/relier', ['kind' => 'network']);
    expect(AccountLink::count())->toBe(1);

    // Seul, le compte personnel voit le lien ; l'ouvrir mène à la CONNEXION du réseau.
    test()->actingAs($me, 'member')->get($c . '/mes-espaces')->assertOk()->assertSee('Espaces reliés')->assertSee('Administration du réseau');
    test()->actingAs($me, 'member')->get($c . '/mes-espaces/' . $link->id . '/ouvrir')->assertRedirect(route('network.login'));

    // Sans session réseau, impossible de relier ; un autre compte ne voit ni n'ouvre ce lien.
    test()->actingAs($me, 'member')->post($c . '/mes-espaces/relier', ['kind' => 'provider'])->assertSessionHas('error');
    $other = account('Bello');
    test()->actingAs($other, 'member')->get($c . '/mes-espaces/' . $link->id . '/ouvrir')->assertNotFound();
    test()->actingAs($other, 'member')->post($c . '/mes-espaces/' . $link->id . '/retirer');
    expect(AccountLink::count())->toBe(1);

    test()->actingAs($me, 'member')->post($c . '/mes-espaces/' . $link->id . '/retirer')->assertSessionHas('success');
    expect(AccountLink::count())->toBe(0)->and(NetworkUser::find($net->id))->not->toBeNull();
});

it('relie un compte du personnel d’une mutuelle par un jeton à usage unique', function () {
    provisionTestMutual();
    tenancy()->end();
    $c = $this->c;
    $h = $this->host;

    $res = asAdmin()->post($h . '/mes-espaces');
    $url = $res->headers->get('Location');
    expect($url)->toStartWith($c . '/mes-espaces/relier/');
    $token = substr($url, strrpos($url, '/') + 1);
    tenancy()->end();
    expect(AccountLinkToken::count())->toBe(1)->and(AccountLinkToken::first()->token_hash)->toBe(hash('sha256', $token));

    $me = account('Awa');
    // GET : confirmation seulement, aucune écriture.
    test()->actingAs($me, 'member')->get($url)->assertOk()->assertSee('Mutuelle Équipe')->assertSee('Relier');
    expect(AccountLink::count())->toBe(0);
    test()->actingAs($me, 'member')->post($url)->assertRedirect($c . '/mes-espaces');
    $link = AccountLink::firstOrFail();
    expect($link->kind)->toBe('mutual_staff')->and($link->mutual_id)->toBe($this->mutual->id);
    test()->actingAs($me, 'member')->get($c . '/mes-espaces')->assertSee('Mutuelle Équipe')->assertSee('Personnel de la mutuelle');
    $open = test()->actingAs($me, 'member')->get($c . '/mes-espaces/' . $link->id . '/ouvrir');
    expect($open->headers->get('Location'))->toContain(parse_url($h, PHP_URL_HOST))->toEndWith('/');

    // Usage unique ; jeton expiré refusé.
    test()->actingAs(account('Bello'), 'member')->post($url)->assertSessionHas('error');
    expect(AccountLink::count())->toBe(1);
    $res2 = asAdmin()->post($h . '/mes-espaces');
    tenancy()->end();
    AccountLinkToken::whereNull('used_at')->update(['expires_at' => now()->subMinute()]);
    test()->actingAs($me, 'member')->get($res2->headers->get('Location'))->assertOk()->assertSee('Ce lien n’est plus valable');
});
