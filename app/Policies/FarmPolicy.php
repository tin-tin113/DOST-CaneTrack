<?php

namespace App\Policies;

use App\Models\Farm;
use App\Models\User;

class FarmPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isRecordkeeper();
    }

    public function view(User $user, Farm $farm): bool
    {
        return $user->canAccessFarm($farm->id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Farm $farm): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Farm $farm): bool
    {
        return $user->isAdmin();
    }
}
