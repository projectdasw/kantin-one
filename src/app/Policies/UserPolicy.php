<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function view(User $user, User $account): bool
    {
        return $this->canManageAccount($user, $account);
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function update(User $user, User $account): bool
    {
        return $this->canManageAccount($user, $account) && ! $account->is_protected;
    }

    public function delete(User $user, User $account): bool
    {
        return $this->update($user, $account)
            && $account->id !== $user->id
            && ! $account->is_active;
    }

    public function restore(User $user, User $account): bool
    {
        return $this->update($user, $account) && $account->trashed();
    }

    public function forceDelete(User $user, User $account): bool
    {
        return $this->update($user, $account) && $account->trashed();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    private function canManageAccount(User $user, User $account): bool
    {
        return $user->isAdministrator()
            && (! $account->isSuperAdmin() || $user->isSuperAdmin());
    }
}
