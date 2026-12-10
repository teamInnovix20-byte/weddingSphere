<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Wedding;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    /**
     * Temporary helper returning the authenticated user, or the seeded demo
     * couple account while auth middleware is not yet enforced everywhere.
     */
    protected function activeUser(): ?User
    {
        return Auth::user()
            ?? User::where('email', 'couple@weddingsphere.lk')->first()
            ?? User::first();
    }

    /**
     * Temporary helper returning the active user's primary wedding, or the
     * first seeded wedding if none is scoped to the current session yet.
     */
    protected function activeWedding(): ?Wedding
    {
        $user = $this->activeUser();

        return $user?->weddings()->latest('wedding_date')->first()
            ?? Wedding::first();
    }
}
