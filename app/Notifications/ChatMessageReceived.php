<?php

namespace App\Notifications;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * In-app alert sent to the other side of an artisan chat when a new message
 * arrives. Deduped per conversation while unread by ChatService.
 */
class ChatMessageReceived extends WorkspaceNotification
{
    private function __construct(
        private readonly int $conversationId,
        private readonly int $messageId,
        private readonly int $vendorId,
        private readonly string $senderName,
        private readonly string $recipientTitle,
        private readonly string $body,
        private readonly string $actionUrl,
    ) {}

    public static function fromMessage(Conversation $conversation, Message $message, User $sender): self
    {
        $message->loadMissing('attachments');
        $conversation->loadMissing(['couple:id,name', 'vendor:id,user_id,business_name']);

        $senderIsVendor = in_array($sender->role, ['vendor'], true)
            || (int) $conversation->vendor?->user_id === (int) $sender->id;

        $plainBody = trim((string) $message->body);
        $preview = $plainBody !== ''
            ? Str::limit(preg_replace('/\s+/', ' ', $plainBody) ?? $plainBody, 160)
            : ($message->attachments->count() === 1
                ? 'Sent an attachment'
                : 'Sent '.$message->attachments->count().' attachments');

        if ($senderIsVendor) {
            $senderName = trim((string) ($conversation->vendor?->business_name ?? '')) ?: 'Your artisan';
            $recipientTitle = "New message from {$senderName}";
            $actionUrl = route('workspace.messages', ['conversation' => $conversation->id]);
        } else {
            $senderName = trim((string) ($conversation->couple?->name ?? $sender->name ?? '')) ?: 'A couple';
            $recipientTitle = "New message from {$senderName}";
            $actionUrl = route('vendor.messages', ['conversation' => $conversation->id]);
        }

        return new self(
            conversationId: (int) $conversation->id,
            messageId: (int) $message->id,
            vendorId: (int) $conversation->vendor_id,
            senderName: $senderName,
            recipientTitle: $recipientTitle,
            body: $preview,
            actionUrl: $actionUrl,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return [
            'category' => self::CATEGORY_MESSAGES,
            'tone' => 'green',
            'icon' => 'message',
            'tag' => 'New Message',
            'title' => $this->recipientTitle,
            'body' => $this->body,
            'reference' => 'Artisan chat',
            'action_label' => 'Open chat',
            'action_url' => $this->actionUrl,
            'wedding_id' => null,
            'meta' => [
                'conversation_id' => $this->conversationId,
                'message_id' => $this->messageId,
                'vendor_id' => $this->vendorId,
                'sender_name' => $this->senderName,
            ],
        ];
    }
}
