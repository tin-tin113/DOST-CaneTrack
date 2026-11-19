<?php

namespace App\Policies;

use App\Models\CultivationActivity;
use App\Models\User;

class CultivationActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isRecordkeeper();
    }

    public function view(User $user, CultivationActivity $activity): bool
    {
        return $user->canAccessPlot($activity->farm_plot_id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->assignedFarms()->exists();
    }

    public function update(User $user, CultivationActivity $activity): bool
    {
        return $user->canAccessPlot($activity->farm_plot_id);
    }

    public function delete(User $user, CultivationActivity $activity): bool
    {
        return $user->canAccessPlot($activity->farm_plot_id);
    }
}
