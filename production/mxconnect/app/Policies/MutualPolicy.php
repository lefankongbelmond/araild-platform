<?php

namespace App\Policies;

use App\Models\Central\Mutual;
use App\Models\Central\NetworkUser;
use App\Support\NetworkAccess;

/**
 * Gestion des mutuelles par l'équipe du réseau. Les RÔLES sont lus dans la matrice
 * App\Support\NetworkAccess (source unique, 2026-12-06) ; la politique garde les conditions
 * d'état (agréer une mutuelle en attente, suspendre une mutuelle active…).
 */
class MutualPolicy
{
    public function viewAny(NetworkUser $user): bool
    {
        return NetworkAccess::can($user, 'network.mutuals.index');
    }

    public function create(NetworkUser $user): bool
    {
        return NetworkAccess::can($user, 'network.mutuals.store');
    }

    public function approve(NetworkUser $user, Mutual $mutual): bool
    {
        return NetworkAccess::can($user, 'network.mutuals.approve') && $mutual->status === 'pending';
    }

    public function suspend(NetworkUser $user, Mutual $mutual): bool
    {
        return NetworkAccess::can($user, 'network.mutuals.suspend') && in_array($mutual->status, ['pending', 'approved'], true);
    }

    public function reactivate(NetworkUser $user, Mutual $mutual): bool
    {
        return NetworkAccess::can($user, 'network.mutuals.reactivate') && $mutual->status === 'suspended';
    }

    /** Fiche d'une mutuelle : comme la liste. */
    public function view(NetworkUser $user, Mutual $mutual): bool
    {
        return NetworkAccess::can($user, 'network.mutuals.show');
    }

    /** Créer ou rétablir l'accès d'un administrateur de la mutuelle. */
    public function manageAccess(NetworkUser $user, Mutual $mutual): bool
    {
        return NetworkAccess::can($user, 'network.mutuals.admin');
    }
}
