<?php

namespace App\Policies;

use App\Models\ProductionExpense;
use App\Models\User;

class ProductionExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isRecordkeeper();
    }

    public function view(User $user, ProductionExpense $expense): bool
    {
        return $user->canAccessPlot($expense->farm_plot_id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->assignedFarms()->exists();
    }

    public function update(User $user, ProductionExpense $expense): bool
    {
        return $user->canAccessPlot($expense->farm_plot_id);
    }

    public function delete(User $user, ProductionExpense $expense): bool
    {
        return $user->canAccessPlot($expense->farm_plot_id);
    }
}
