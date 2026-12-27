<?php

namespace App\Policies;

use App\Models\BudgetCategory;
use App\Models\User;

class BudgetCategoryPolicy
{
    public function view(User $user, BudgetCategory $category): bool
    {
        return $this->owns($user, $category);
    }

    public function update(User $user, BudgetCategory $category): bool
    {
        return $this->owns($user, $category);
    }

    public function delete(User $user, BudgetCategory $category): bool
    {
        return $this->owns($user, $category);
    }

    private function owns(User $user, BudgetCategory $category): bool
    {
        return (int) $category->wedding?->user_id === (int) $user->getKey();
    }
}
