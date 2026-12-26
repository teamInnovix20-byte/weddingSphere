<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Notifications\ChatMessageReceived;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Direct couple-to-vendor chat persistence.
 *
 * Attachments are stored on the private `local` disk and only served through
 * authenticated download routes. Notifications go through the existing
 * in-app notification preferences (`vendor_messages` topic).
 */
class ChatService
{
    public const MAX_ATTACHMENTS = 3;

    public const MAX_BODY_LENGTH = 4000;

    /**
     * Conversations visible to the signed-in couple or vendor account.
     *
     * @return EloquentCollection<int, Conversation>
     */
    public function conversationsFor(User $user): EloquentCollection
    {
        return Conversation::query()
            ->forParticipant($user)
            ->with([
                'couple:id,name,profile_photo_path',
                'vendor:id,user_id,business_name,slug,category,location,island_wide,verification_status',
                'latestMessage.attachments',
            ])
            ->withUnreadCount($user)
            ->orderByRaw('COALESCE(last_message_at, created_at) DESC')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * How many messages the other side sent that this account has not read.
     */
    public function unreadTotal(User $user): int
    {
        if (! in_array($user->role, ['couple', 'vendor'], true)) {
            return 0;
        }

        return (int) Conversation::query()
            ->forParticipant($user)
            ->withUnreadCount($user)
            ->get()
            ->sum('unread_count');
    }

    /**
     * Find or create the single thread between a couple and an artisan.
     */
    public function findOrCreateForCouple(User $couple, Vendor $vendor): Conversation
    {
        return Conversation::query()->firstOrCreate([
            'couple_id' => $couple->id,
            'vendor_id' => $vendor->id,
        ]);
    }

    /**
     * Approved storefront a couple may open a draft chat with.
     */
    public function resolveCoupleDraftVendor(string $slug): ?Vendor
    {
        $vendor = Vendor::query()
            ->where('slug', $slug)
            ->approved()
            ->first();

        return $vendor !== null && $vendor->isPubliclyVisible() ? $vendor : null;
    }

    /**
     * Resolve the couple/vendor pair a vendor account may start a chat with.
     *
     * A vendor may only message a couple who submitted an inquiry to one of
     * their storefronts and whose inquiry is linked to a signed-in couple.
     *
     * @return array{couple: User, vendor: Vendor, inquiry: VendorInquiry}|null
     */
    public function resolveVendorDraft(User $vendorOwner, int $coupleId, ?int $inquiryId = null): ?array
    {
        if ($coupleId <= 0) {
            return null;
        }

        $ownedVendorIds = Vendor::query()
            ->where('user_id', $vendorOwner->id)
            ->pluck('id');

        if ($ownedVendorIds->isEmpty()) {
            return null;
        }

        $couple = User::query()
            ->whereKey($coupleId)
            ->where('role', 'couple')
            ->first();

        if ($couple === null) {
            return null;
        }

        $query = VendorInquiry::query()
            ->with('vendor:id,user_id,business_name,slug')
            ->whereIn('vendor_id', $ownedVendorIds)
            ->where('user_id', $couple->id)
            ->orderByDesc('id');

        if ($inquiryId !== null && $inquiryId > 0) {
            $query->whereKey($inquiryId);
        }

        $inquiry = $query->first();

        if ($inquiry === null || $inquiry->vendor === null) {
            return null;
        }

        return [
            'couple' => $couple,
            'vendor' => $inquiry->vendor,
            'inquiry' => $inquiry,
        ];
    }

    /**
     * Conversation for a resolved vendor draft.
     *
     * @param  array{couple: User, vendor: Vendor, inquiry: VendorInquiry}  $draft
     */
    public function findOrCreateForVendorDraft(array $draft): Conversation
    {
        return Conversation::query()->firstOrCreate([
            'couple_id' => $draft['couple']->id,
            'vendor_id' => $draft['vendor']->id,
        ]);
    }

    /**
     * @return EloquentCollection<int, Message>
     */
    public function messagesFor(Conversation $conversation): EloquentCollection
    {
        return $conversation->messages()
            ->with(['sender:id,name,role', 'attachments'])
            ->orderBy('id')
            ->get();
    }

    /**
     * Store a message plus optional private attachments and alert the other side.
     *
     * @param  list<UploadedFile>  $files
     */
    public function sendMessage(Conversation $conversation, User $sender, ?string $body, array $files = []): Message
    {
        if (! $conversation->isParticipant($sender)) {
            throw new InvalidArgumentException('You do not participate in this conversation.');
        }

        $body = trim((string) $body);
        $body = $body === '' ? null : $body;

        if ($body === null && $files === []) {
            throw new InvalidArgumentException('Please write a message or attach a file.');
        }

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ];

        $storedPaths = [];

        try {
            $message = DB::transaction(function () use ($conversation, $sender, $body, $files, $allowed, &$storedPaths): Message {
                $message = $conversation->messages()->create([
                    'sender_id' => $sender->id,
                    'body' => $body,
                ]);

                foreach ($files as $file) {
                    $mime = (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream');

                    if (! isset($allowed[$mime])) {
                        throw new InvalidArgumentException('Attachments must be JPG, PNG, WebP or PDF files.');
                    }

                    $extension = $allowed[$mime];
                    $name = Str::uuid()->toString().'.'.$extension;
                    $directory = 'chat/'.$conversation->id;

                    $path = Storage::disk('local')->putFileAs($directory, $file, $name);

                    if (! is_string($path) || $path === '') {
                        throw new RuntimeException('Unable to store the attachment.');
                    }

                    $storedPaths[] = $path;

                    $originalName = basename((string) $file->getClientOriginalName());
                    $originalName = Str::limit($originalName !== '' ? $originalName : 'attachment.'.$extension, 200, '');

                    $message->attachments()->create([
                        'disk' => 'local',
                        'path' => $path,
                        'original_name' => $originalName,
                        'mime_type' => $mime,
                        'size' => (int) $file->getSize(),
                    ]);
                }

                $readColumn = $conversation->readColumnFor($sender);
                $updates = ['last_message_at' => $message->created_at ?? now()];

                if ($readColumn !== null) {
                    $updates[$readColumn] = $message->id;
                }

                $conversation->forceFill($updates)->save();

                return $message;
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        $message->load(['sender:id,name,role', 'attachments']);
        $conversation->loadMissing(['couple', 'vendor.user']);

        $this->notifyRecipient($conversation, $message, $sender);

        return $message;
    }

    public function markRead(Conversation $conversation, User $user): void
    {
        if ($conversation->isParticipant($user)) {
            $conversation->markReadBy($user);
        }
    }

    /**
     * Private attachment response metadata.
     *
     * @return array{disk: string, path: string, name: string, mime: string}
     */
    public function attachmentFile(MessageAttachment $attachment): array
    {
        return [
            'disk' => $attachment->disk ?: 'local',
            'path' => $attachment->path,
            'name' => $attachment->original_name,
            'mime' => $attachment->mime_type ?: 'application/octet-stream',
        ];
    }

    /**
     * Alert the other participant, deduped while an unread chat alert exists.
     */
    private function notifyRecipient(Conversation $conversation, Message $message, User $sender): void
    {
        $recipient = (int) $conversation->couple_id === (int) $sender->id
            ? $conversation->vendor?->user
            : $conversation->couple;

        if (! $recipient instanceof User || (int) $recipient->id === (int) $sender->id) {
            return;
        }

        $alreadyUnread = $recipient->unreadNotifications()
            ->where('type', ChatMessageReceived::class)
            ->get()
            ->contains(function ($notification) use ($conversation): bool {
                $data = is_array($notification->data) ? $notification->data : [];

                return (int) data_get($data, 'meta.conversation_id') === (int) $conversation->id;
            });

        if ($alreadyUnread) {
            return;
        }

        $recipient->notify(ChatMessageReceived::fromMessage($conversation, $message, $sender));
    }
}
