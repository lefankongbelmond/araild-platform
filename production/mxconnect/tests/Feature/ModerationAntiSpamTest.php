<?php

/*
 * Écosystème, phase 5, lot C3b (2026-12-26) : anti-spam (quotas, liens retenus pour les comptes
 * récents), publications retenues, journal de modération, modération déléguée aux mutuelles.
 */

use App\Models\Central\NetworkUser;
use App\Models\Social\Comment;
use App\Models\Social\ModerationLog;
use App\Models\Social\Post;
use App\Models\Social\Report;
use App\Models\Social\SocialNotification;
use App\Models\Social\SocialSetting;
use App\Models\Social\MutualProfile;
use Spatie\Permission\Models\Role;

afterEach(function () {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
});

function modNet(string $role = 'moderator'): NetworkUser
{
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    Role::findOrCreate($role, 'network');
    $u = NetworkUser::factory()->create(['mfa_enabled' => true]);
    $u->assignRole($role);

    return $u;
}

it('applique les quotas, retient les liens des comptes récents et trace les décisions du modérateur', function () {
    SocialSetting::put('spam_posts_per_day', 2);
    SocialSetting::put('spam_comments_per_hour', 2);
    $new = account('Nouvelle');
    $old = account('Ancienne');
    $old->forceFill(['created_at' => now()->subDays(10)])->save();

    // Compte récent : publication avec lien retenue, invisible, sans mention notifiée.
    $this->actingAs($new, 'member')->post(route('social.post.store'), ['body' => 'Gagnez vite https://exemple-douteux.test/promo'])
        ->assertSessionHas('ok', fn ($m) => str_contains($m, 'vérification'));
    $held = Post::where('public_account_id', $new->id)->latest('id')->firstOrFail();
    expect($held->status)->toBe('held')->and($held->published_at)->toBeNull();
    expect(ModerationLog::where('action', 'held')->where('target_id', $held->id)->value('actor_kind'))->toBe('system');
    $this->get(route('social.post', $held->id))->assertNotFound();

    $this->actingAs($new, 'member')->post(route('social.post.store'), ['body' => 'Bonjour à toutes et à tous'])->assertSessionHas('ok');
    expect(Post::where('public_account_id', $new->id)->latest('id')->value('status'))->toBe('published');
    // Quota de 2 publications en 24 h atteint (la retenue compte).
    $this->actingAs($new, 'member')->post(route('social.post.store'), ['body' => 'Troisième message'])->assertSessionHasErrors('body');

    // Compte ancien : le lien passe.
    $this->actingAs($old, 'member')->post(route('social.post.store'), ['body' => 'Voir https://www.who.int'])->assertSessionHas('ok');
    $pub = Post::where('public_account_id', $old->id)->latest('id')->firstOrFail();
    expect($pub->status)->toBe('published');

    // Commentaires : lien refusé pour un compte récent, quota horaire.
    $this->actingAs($new, 'member')->post(route('social.comment.store', $pub->id), ['body' => 'Cliquez https://spam.test'])->assertSessionHasErrors('body');
    $this->actingAs($new, 'member')->post(route('social.comment.store', $pub->id), ['body' => 'Merci'])->assertSessionHasNoErrors();
    $this->actingAs($new, 'member')->post(route('social.comment.store', $pub->id), ['body' => 'Merci encore'])->assertSessionHasNoErrors();
    $this->actingAs($new, 'member')->post(route('social.comment.store', $pub->id), ['body' => 'Et encore'])->assertSessionHasErrors('body');

    // Modérateur : file des retenues, refus motivé obligatoire, publication.
    $this->app['auth']->forgetGuards();
    $mod = modNet();
    $this->actingAs($mod, 'network')->withSession(['mfa_passed' => true])->get(route('network.moderation.held'))->assertOk()->assertSee('exemple-douteux.test');
    $this->actingAs($mod, 'network')->withSession(['mfa_passed' => true])
        ->post(route('network.moderation.held.decide', $held->id), ['decision' => 'reject'])->assertSessionHasErrors('note');
    $this->actingAs($mod, 'network')->withSession(['mfa_passed' => true])
        ->post(route('network.moderation.held.decide', $held->id), ['decision' => 'approve'])->assertSessionHas('success');
    expect($held->fresh()->status)->toBe('published')
        ->and(SocialNotification::where('public_account_id', $new->id)->where('type', 'moderation')->exists())->toBeTrue()
        ->and(ModerationLog::where('action', 'approve_held')->where('target_id', $held->id)->value('actor_id'))->toBe((string) $mod->id);
    $this->get(route('social.post', $held->id))->assertOk();

    // Un analyste n'a pas accès à la modération ; le journal liste les décisions.
    $this->app['auth']->forgetGuards();
    $this->actingAs(modNet('analyst'), 'network')->withSession(['mfa_passed' => true])->get(route('network.moderation.log'))->assertForbidden();
    $this->app['auth']->forgetGuards();
    $this->actingAs($mod, 'network')->withSession(['mfa_passed' => true])->get(route('network.moderation.log', ['action' => 'approve_held']))
        ->assertOk()->assertSee('Publication retenue publiée');

    // Réglages : 0 désactive la règle des liens.
    SocialSetting::put('spam_link_hold_days', 0);
    SocialSetting::put('spam_posts_per_day', 0);
    $this->app['auth']->forgetGuards();
    $this->actingAs($new, 'member')->post(route('social.post.store'), ['body' => 'Lien https://www.who.int autorisé'])->assertSessionHas('ok');
    expect(Post::where('public_account_id', $new->id)->latest('id')->value('status'))->toBe('published');
});

it('délègue à la mutuelle les signalements de son périmètre, sans le nom de la personne qui signale', function () {
    provisionTestMutual();
    tenancy()->end();
    $this->mutual->forceFill(['status' => 'approved'])->save();
    MutualProfile::firstOrCreate(['mutual_id' => $this->mutual->id], ['category' => 'mutuelle']);
    staffUser('auditeur@equipe.test', ['auditor']);
    staffUser('cm@equipe.test', ['community_manager']);
    tenancy()->end();
    $this->country = \App\Models\Central\Country::findOrFail($this->mutual->country_id);
    $other = mutualPage();

    $author = account('Auteur');
    $reporter = account('Signaleuse');
    $post = Post::create(['mutual_id' => $this->mutual->id, 'type' => 'texte', 'body' => 'Campagne de vaccination samedi', 'visibility' => 'public', 'status' => 'published', 'published_at' => now()]);
    $c = Comment::create(['post_id' => $post->id, 'public_account_id' => $author->id, 'body' => 'Commentaire insultant à masquer']);
    $otherPost = Post::create(['mutual_id' => $other->id, 'type' => 'texte', 'body' => 'Publication d’une autre mutuelle', 'visibility' => 'public', 'status' => 'published', 'published_at' => now()]);
    $this->actingAs($reporter, 'member')->post(route('social.comment.report', $c->id), ['reason' => 'haine'])->assertSessionHasNoErrors();
    $this->actingAs($reporter, 'member')->post(route('social.post.report', $otherPost->id), ['reason' => 'spam'])->assertSessionHasNoErrors();
    $mine = Report::where('comment_id', $c->id)->firstOrFail();
    $foreign = Report::where('post_id', $otherPost->id)->firstOrFail();
    $this->app['auth']->forgetGuards();

    $h = $this->host . '/reseau-social/signalements';
    as_('auditeur@equipe.test')->get($h)->assertForbidden();
    as_('cm@equipe.test')->get($h)->assertOk()->assertSee('Commentaire insultant à masquer')
        ->assertDontSee('Publication d’une autre mutuelle')->assertDontSee('Signaleuse');
    as_('cm@equipe.test')->post($h . '/' . $foreign->id . '/masquer')->assertNotFound();
    as_('cm@equipe.test')->post($h . '/' . $mine->id . '/masquer', ['note' => 'Propos injurieux'])->assertSessionHas('success');
    tenancy()->end();

    expect($c->fresh()->status)->toBe('hidden')->and($mine->fresh()->status)->toBe('resolved')
        ->and($foreign->fresh()->status)->toBe('open');
    $log = ModerationLog::where('report_id', $mine->id)->firstOrFail();
    expect($log->actor_kind)->toBe('mutual')->and($log->mutual_id)->toBe($this->mutual->id)->and($log->note)->toBe('Propos injurieux');

    // L'équipe MX-CONNECT voit la décision de la mutuelle ; un signalement déjà traité n'est plus modifiable.
    $mod = modNet();
    $this->actingAs($mod, 'network')->withSession(['mfa_passed' => true])->get(route('network.moderation.index', ['statut' => 'resolved']))
        ->assertOk()->assertSee('Propos injurieux');
    $this->actingAs($mod, 'network')->withSession(['mfa_passed' => true])->post(route('network.moderation.dismiss', $mine->id))->assertStatus(422);
    $this->actingAs($mod, 'network')->withSession(['mfa_passed' => true])->post(route('network.moderation.dismiss', $foreign->id), ['note' => 'Information exacte'])
        ->assertSessionHas('success');
    expect(ModerationLog::where('report_id', $foreign->id)->where('action', 'dismiss')->value('note'))->toBe('Information exacte');
});
