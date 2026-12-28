<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WeddingTask;

class WeddingTaskPolicy
{
    public function update(User $user, WeddingTask $task): bool
    {
        return $this->owns($user, $task);
    }

    public function delete(User $user, WeddingTask $task): bool
    {
        return $this->owns($user, $task);
    }

    private function owns(User $user, WeddingTask $task): bool
    {
        return (int) $task->wedding?->user_id === (int) $user->getKey();
    }
}
