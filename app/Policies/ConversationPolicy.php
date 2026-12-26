<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    /**
     * Only the couple who started the chat or the owner of the vendor
     * storefront may read a conversation.
     */
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->isParticipant($user);
    }

    /**
     * Sending follows the same participant rule as reading.
     */
    public function send(User $user, Conversation $conversation): bool
    {
        return $conversation->isParticipant($user);
    }
}
