<?php

namespace App\Policies;

use App\Models\SavedVendor;
use App\Models\User;

class SavedVendorPolicy
{
    public function view(User $user, SavedVendor $savedVendor): bool
    {
        return (int) $savedVendor->user_id === (int) $user->getKey();
    }

    public function update(User $user, SavedVendor $savedVendor): bool
    {
        return $this->view($user, $savedVendor);
    }

    public function delete(User $user, SavedVendor $savedVendor): bool
    {
        return $this->view($user, $savedVendor);
    }
}
