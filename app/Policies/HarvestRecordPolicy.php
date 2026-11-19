<?php

namespace App\Policies;

use App\Models\HarvestRecord;
use App\Models\User;

class HarvestRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isRecordkeeper();
    }

    public function view(User $user, HarvestRecord $harvest): bool
    {
        return $user->canAccessPlot($harvest->farm_plot_id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->assignedFarms()->exists();
    }

    public function update(User $user, HarvestRecord $harvest): bool
    {
        return $user->canAccessPlot($harvest->farm_plot_id);
    }

    public function delete(User $user, HarvestRecord $harvest): bool
    {
        return $user->canAccessPlot($harvest->farm_plot_id);
    }
}
