<?php

namespace App\Providers;

use App\Models\Central\Mutual;
use App\Policies\MutualPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /** Models live under App\Models\{Central,Tenant}, so policies are mapped explicitly. */
    protected $policies = [
        Mutual::class => MutualPolicy::class,
    ];

    public function register(): void
    {
        $this->app->bind(
            \App\Payments\Contracts\PaymentDriver::class,
            \App\Payments\Drivers\SandboxDriver::class,   // swap per provider in production
        );
    }

    public function boot(): void
    {
        // Network configuration (countries/currencies/locales/providers).
        // Réseau : rôles lus dans la matrice App\Support\NetworkAccess (source unique, 2026-12-06).
        Gate::define('manage-config', fn ($user) => $user instanceof \App\Models\Central\NetworkUser && \App\Support\NetworkAccess::can($user, 'network.config.currencies.store'));
        Gate::define('view-config',   fn ($user) => $user instanceof \App\Models\Central\NetworkUser && \App\Support\NetworkAccess::can($user, 'network.config.index'));
        // Route en cours de l'espace réseau (facturation, santé, PRA, consolidation…).
        Gate::define('network-route', fn ($user) => $user instanceof \App\Models\Central\NetworkUser && \App\Support\NetworkAccess::can($user, request()->route()?->getName()));

        // Mutual parameters (antennas, guarantees, act types, medicines, ceilings).
        // Evaluated against the tenant guard's user once tenancy is initialized.
        Gate::define('manage-parameters', fn ($user) => $user->hasRole('mutual_admin'));
    }
}
