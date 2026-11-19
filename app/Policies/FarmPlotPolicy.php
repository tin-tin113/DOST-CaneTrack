<?php

namespace App\Policies;

use App\Models\FarmPlot;
use App\Models\User;

class FarmPlotPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isRecordkeeper();
    }

    public function view(User $user, FarmPlot $farmPlot): bool
    {
        return $user->canAccessFarm($farmPlot->farm_id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, FarmPlot $farmPlot): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, FarmPlot $farmPlot): bool
    {
        return $user->isAdmin();
    }
}
