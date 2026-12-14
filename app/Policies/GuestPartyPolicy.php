<?php

namespace App\Policies;

use App\Models\GuestParty;
use App\Models\User;

class GuestPartyPolicy
{
    /**
     * Couples can always land on the guest index (which gives an empty state).
     */
    public function viewAny(User $user): bool
    {
        return $user->weddings()->exists();
    }

    /**
     * A household may only be seen by the couple that owns its wedding.
     */
    public function view(User $user, GuestParty $guestParty): bool
    {
        return $guestParty->wedding()->where('user_id', $user->id)->exists();
    }

    /**
     * Creating a household requires at least one wedding to attach it to.
     */
    public function create(User $user): bool
    {
        return $user->weddings()->exists();
    }

    /**
     * Editing is restricted to the owning couple.
     */
    public function update(User $user, GuestParty $guestParty): bool
    {
        return $guestParty->wedding()->where('user_id', $user->id)->exists();
    }

    /**
     * Deleting is restricted to the owning couple.
     */
    public function delete(User $user, GuestParty $guestParty): bool
    {
        return $guestParty->wedding()->where('user_id', $user->id)->exists();
    }
}
