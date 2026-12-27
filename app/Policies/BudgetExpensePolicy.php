<?php

namespace App\Policies;

use App\Models\BudgetExpense;
use App\Models\User;

class BudgetExpensePolicy
{
    public function view(User $user, BudgetExpense $expense): bool
    {
        return $this->owns($user, $expense);
    }

    public function update(User $user, BudgetExpense $expense): bool
    {
        return $this->owns($user, $expense);
    }

    public function delete(User $user, BudgetExpense $expense): bool
    {
        return $this->owns($user, $expense);
    }

    private function owns(User $user, BudgetExpense $expense): bool
    {
        return (int) $expense->wedding?->user_id === (int) $user->getKey();
    }
}
