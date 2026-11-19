<?php

namespace App\Policies;

use App\Models\CroppingCycle;
use App\Models\User;

class CroppingCyclePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isRecordkeeper();
    }

    public function view(User $user, CroppingCycle $croppingCycle): bool
    {
        return $user->canAccessPlot($croppingCycle->farm_plot_id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, CroppingCycle $croppingCycle): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, CroppingCycle $croppingCycle): bool
    {
        return $user->isAdmin();
    }
}
