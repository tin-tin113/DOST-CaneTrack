<?php

namespace App\Policies;

use App\Models\Farmer;
use App\Models\User;

class FarmerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isRecordkeeper();
    }

    public function view(User $user, Farmer $farmer): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $farmer->farms()
            ->whereHas('assignedUsers', fn ($query) => $query->where('users.id', $user->id))
            ->exists();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Farmer $farmer): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Farmer $farmer): bool
    {
        return $user->isAdmin();
    }
}
