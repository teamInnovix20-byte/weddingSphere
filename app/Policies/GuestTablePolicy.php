<?php

namespace App\Policies;

use App\Models\GuestTable;
use App\Models\User;

class GuestTablePolicy
{
    /**
     * Seating tables are scoped to the owning couple's wedding.
     */
    public function view(User $user, GuestTable $guestTable): bool
    {
        return $guestTable->wedding()->where('user_id', $user->id)->exists();
    }

    /**
     * Only the owning couple may create tables for their wedding.
     */
    public function create(User $user): bool
    {
        return $user->weddings()->exists();
    }

    /**
     * Only the owning couple may change a table.
     */
    public function update(User $user, GuestTable $guestTable): bool
    {
        return $guestTable->wedding()->where('user_id', $user->id)->exists();
    }

    /**
     * Only the owning couple may delete a table.
     */
    public function delete(User $user, GuestTable $guestTable): bool
    {
        return $guestTable->wedding()->where('user_id', $user->id)->exists();
    }
}
