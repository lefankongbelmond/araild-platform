<?php

/*
 * Lot N2 (2027-01-04) : App Center → Comptes et appareils. Enregistrement de l'appareil (connexion,
 * pages, signal de la page), pays et sexe facultatifs, filtres, chiffres comptés, droits (IP réservée),
 * export journalisé, effacement des adresses IP après 90 jours.
 */

use App\Models\Central\NetworkUser;
use App\Models\Social\AccountDevice;
use App\Services\Social\DeviceActivityService;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

function devNet(string $role): NetworkUser
{
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    Role::findOrCreate($role, 'network');
    $u = NetworkUser::factory()->create(['mfa_enabled' => true]);
    $u->assignRole($role);

    return $u;
}

const DEV_ANDROID = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36';
const DEV_WINDOWS = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36 Edg/131.0';

it('enregistre l’appareil à la connexion, au fil des pages et par le signal de la page ; pays et sexe restent facultatifs', function () {
    $awa = account('Awa');
    $awa->forceFill(['email' => 'awa@test.cm', 'password' => 'Secret-2026'])->save();

    $this->withHeader('User-Agent', DEV_ANDROID)->withServerVariables(['REMOTE_ADDR' => '41.202.219.10'])
        ->post(route('social.login.store'), ['login' => 'awa@test.cm', 'password' => 'Secret-2026'])->assertRedirect();
    $d = AccountDevice::sole();
    expect($d->device_type)->toBe('mobile')->and($d->os)->toBe('Android')->and($d->browser)->toBe('Chrome')
        ->and($d->last_ip)->toBe('41.202.219.10')->and($d->last_login_at)->not->toBeNull()->and($d->app_mode)->toBeNull();

    // Signal de la page : application Android, réseau mobile 3G. Valeurs hors liste refusées.
    $this->postJson(route('social.device.beacon'), ['mode' => 'twa', 'net' => 'cellular', 'eff' => '3g'])->assertNoContent();
    $this->postJson(route('social.device.beacon'), ['mode' => 'satellite'])->assertStatus(422);
    $d->refresh();
    expect($d->app_mode)->toBe('twa')->and($d->net_type)->toBe('cellular')->and($d->net_effective)->toBe('3g');

    // Autre appareil (ordinateur) au fil des pages : une 2e ligne, au plus une fois par session toutes les 30 min.
    $this->withHeader('User-Agent', DEV_WINDOWS)->withSession(['mx_dev_at' => 0])->get(route('social.settings'))->assertOk()
        ->assertSee('data-device-beacon=', false)->assertSee('name="gender"', false)->assertSee('name="country_code"', false);
    expect(AccountDevice::count())->toBe(2)->and(AccountDevice::where('os', 'Windows')->value('browser'))->toBe('Edge');

    // Pays et sexe : facultatifs, contrôlés.
    $base = ['first_name' => 'Awa', 'last_name' => 'Test', 'email' => 'awa@test.cm', 'profile_visibility' => 'public'];
    $this->post(route('social.settings.update'), $base + ['country_code' => 'XX', 'gender' => 'female'])->assertSessionHasErrors('country_code');
    $this->post(route('social.settings.update'), $base + ['country_code' => 'CM', 'gender' => 'female'])->assertSessionHasNoErrors();
    expect($awa->fresh()->getAttributes())->toMatchArray(['country_code' => 'CM', 'gender' => 'female']);
    $this->post(route('social.settings.update'), $base)->assertSessionHasNoErrors();
    expect($awa->fresh()->getAttributes()['gender'])->toBeNull();

    // Effacement des adresses IP après 90 jours sans activité.
    AccountDevice::where('os', 'Android')->update(['last_seen_at' => now()->subDays(91)]);
    expect(app(DeviceActivityService::class)->purgeIps())->toBe(1);
    expect(AccountDevice::where('os', 'Android')->value('last_ip'))->toBeNull()->and(AccountDevice::where('os', 'Windows')->value('last_ip'))->not->toBeNull();
});

it('filtre, compte et exporte avec journal ; IP réservée au super-admin et à la sécurité', function () {
    [$awa, $bello, $chantal] = [account('Awa'), account('Bello'), account('Chantal')];
    $awa->forceFill(['country_code' => 'CM', 'gender' => 'female', 'city' => 'Douala'])->save();
    $bello->forceFill(['country_code' => 'SN', 'gender' => 'male', 'city' => 'Dakar'])->save();
    $demo = account('Demo'); $demo->forceFill(['is_demo' => true])->save();
    $now = now();
    DB::connection('central')->table('account_devices')->insert([
        ['public_account_id' => $awa->id, 'device_key' => sha1('a1'), 'device_type' => 'mobile', 'os' => 'Android', 'browser' => 'Chrome', 'app_mode' => 'twa', 'net_type' => 'cellular', 'net_effective' => '4g', 'last_ip' => '41.202.1.1', 'last_seen_at' => $now->copy()->subDays(2), 'first_seen_at' => $now, 'created_at' => $now, 'updated_at' => $now],
        ['public_account_id' => $awa->id, 'device_key' => sha1('a2'), 'device_type' => 'desktop', 'os' => 'Windows', 'browser' => 'Edge', 'app_mode' => 'web', 'net_type' => 'wifi', 'net_effective' => null, 'last_ip' => '41.202.1.2', 'last_seen_at' => $now->copy()->subDays(20), 'first_seen_at' => $now, 'created_at' => $now, 'updated_at' => $now],
        ['public_account_id' => $bello->id, 'device_key' => sha1('b1'), 'device_type' => 'desktop', 'os' => 'macOS', 'browser' => 'Safari', 'app_mode' => 'pwa', 'net_type' => null, 'net_effective' => null, 'last_ip' => '196.1.1.1', 'last_seen_at' => $now->copy()->subDays(100), 'first_seen_at' => $now, 'created_at' => $now, 'updated_at' => $now],
    ]);

    // Droits : modérateur et analyste refusés ; administrateur ARAILD sans IP ; super-admin avec IP.
    foreach (['moderator', 'analyst'] as $role) {
        $this->actingAs(devNet($role), 'network')->withSession(['mfa_passed' => true])->get(route('network.appcenter.accounts'))->assertForbidden();
    }
    $admin = devNet('araild_admin');
    $this->actingAs($admin, 'network')->withSession(['mfa_passed' => true])->get(route('network.appcenter.accounts'))->assertOk()
        ->assertSee('Awa')->assertSee('Chantal')->assertDontSee('Demo')->assertDontSee('41.202.1.1')
        ->assertSee('Application Android')->assertSee('Réseau mobile (4G)');
    $res = $this->get(route('network.appcenter.accounts', ['mode' => 'twa']));
    expect($res->viewData('sum')['total'])->toBe(1);
    $this->get(route('network.appcenter.accounts', ['seen' => 'never']))->assertSee('Chantal')->assertDontSee('Dakar');
    $this->get(route('network.appcenter.accounts', ['seen' => 'older']))->assertSee('Dakar')->assertDontSee('Douala');
    $sum = $this->get(route('network.appcenter.accounts'))->viewData('sum');
    expect($sum['total'])->toBe(3)->and($sum['active30'])->toBe(1)->and($sum['types'])->toMatchArray(['mobile' => 1, 'desktop' => 1, '' => 1])
        ->and($sum['genders'])->toMatchArray(['female' => 1, 'male' => 1, '' => 1])->and($sum['countries'])->toMatchArray(['CM' => 1, 'SN' => 1]);

    $csv = $this->get(route('network.appcenter.accounts.export', ['country' => 'CM', 'format' => 'csv']))->assertOk();
    expect($csv->getContent())->toContain('Awa')->toContain('Cameroun')->not->toContain('Bello')->not->toContain('41.202.1.1')->not->toContain('Dernière adresse IP');
    $log = DB::connection('central')->table('account_export_logs')->sole();
    expect($log->rows)->toBe(1)->and((bool) $log->with_ip)->toBeFalse()->and(json_decode($log->filters, true))->toBe(['country' => 'CM']);

    $sa = devNet('super_admin');
    $this->actingAs($sa, 'network')->withSession(['mfa_passed' => true])->get(route('network.appcenter.accounts'))->assertSee('41.202.1.1');
    $csv = $this->get(route('network.appcenter.accounts.export', ['format' => 'csv']))->assertOk();
    expect($csv->getContent())->toContain('41.202.1.1')->toContain('Dernière adresse IP');
    expect(DB::connection('central')->table('account_export_logs')->where('with_ip', true)->count())->toBe(1);
    $this->get(route('network.appcenter.accounts'))->assertSee('avec adresses IP');
});
