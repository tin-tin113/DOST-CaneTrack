<?php

namespace App\Policies;

use App\Models\AgriculturalInput;
use App\Models\User;

class AgriculturalInputPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isRecordkeeper();
    }

    public function view(User $user, AgriculturalInput $input): bool
    {
        return $user->canAccessPlot($input->farm_plot_id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->assignedFarms()->exists();
    }

    public function update(User $user, AgriculturalInput $input): bool
    {
        return $user->canAccessPlot($input->farm_plot_id);
    }

    public function delete(User $user, AgriculturalInput $input): bool
    {
        return $user->canAccessPlot($input->farm_plot_id);
    }
}
