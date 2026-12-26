<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesChatPortal;

/**
 * Signed-in vendor's chat portal (`/vendor/messages`).
 */
class VendorChatController extends Controller
{
    use ManagesChatPortal;

    protected function portal(): string
    {
        return 'vendor';
    }

    protected function prefix(): string
    {
        return 'vendor.messages';
    }

    protected function pageView(): string
    {
        return 'vendor.messages.index';
    }
}
