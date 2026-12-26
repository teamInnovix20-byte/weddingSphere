<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesChatPortal;

/**
 * Signed-in couple's chat portal (`/workspace/messages`).
 */
class ChatController extends Controller
{
    use ManagesChatPortal;

    protected function portal(): string
    {
        return 'couple';
    }

    protected function prefix(): string
    {
        return 'workspace.messages';
    }

    protected function pageView(): string
    {
        return 'workspace.messages.index';
    }
}
