<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * The authenticated user for the current request.
     */
    protected function activeUser(): ?User
    {
        return Auth::user();
    }

    /**
     * The active user's primary wedding (the one workspaces operate on).
     */
    protected function activeWedding(): ?Wedding
    {
        return $this->activeUser()?->weddings()->latest('wedding_date')->first();
    }
}
