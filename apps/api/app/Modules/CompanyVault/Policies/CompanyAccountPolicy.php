<?php

namespace App\Modules\CompanyVault\Policies;

use App\Models\CompanyAccount;
use App\Models\User;

class CompanyAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isGuest();
    }

    public function view(User $user, CompanyAccount $account): bool
    {
        if ($user->isGuest()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isManager()) {
            return in_array($account->visibility, ['managers', 'team'], true);
        }

        return $account->visibility === 'team';
    }

    public function create(User $user): bool
    {
        return $user->isManager();
    }

    public function update(User $user, CompanyAccount $account): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isManager() && $account->visibility !== 'admins_only';
    }

    public function delete(User $user, CompanyAccount $account): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isManager() && $account->visibility !== 'admins_only';
    }

    public function reveal(User $user, CompanyAccount $account): bool
    {
        return $this->view($user, $account);
    }
}
