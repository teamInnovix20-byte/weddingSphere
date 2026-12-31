<?php

namespace App\Http\Controllers\Concerns;

use App\Http\Requests\SendChatMessageRequest;
use App\Models\Booking;
use App\Models\Conversation;
use App\Models\MessageAttachment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Services\ChatService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Shared couple and vendor portal actions for the artisan chat.
 *
 * Each portal only differs by its route name prefix, page view, access guard
 * and the sign-in-side draft resolution.
 */
trait ManagesChatPortal
{
    abstract protected function portal(): string;

    /**
     * Route name prefix, e.g. `workspace.messages` or `vendor.messages`.
     */
    abstract protected function prefix(): string;

    abstract protected function pageView(): string;

    protected function chat(): ChatService
    {
        return app(ChatService::class);
    }

    protected function guardPortal(Request $request): User
    {
        $user = $request->user();

        if ($this->portal() === 'couple') {
            abort_unless($user !== null && $user->role === 'couple', 403);
        } else {
            abort_unless($user !== null && $user->role === 'vendor' && $user->vendor !== null, 403);
        }

        /** @var User $user */
        return $user;
    }

    public function index(Request $request): View|RedirectResponse
    {
        $user = $this->guardPortal($request);
        $chat = $this->chat();

        $conversations = $chat->conversationsFor($user);
        $conversation = null;
        $messages = collect();
        $draft = null;

        $conversationId = (int) $request->query('conversation', 0);

        if ($conversationId > 0) {
            $conversation = $conversations->firstWhere('id', $conversationId);
            abort_unless($conversation instanceof Conversation, 404);

            $chat->markRead($conversation, $user);
            $conversation->unread_count = 0;
            $messages = $chat->messagesFor($conversation);
        } else {
            $draftResult = $this->resolveDraftFromRequest($request, $user);

            if (is_string($draftResult)) {
                return redirect()->route($this->prefix())->with('error', $draftResult);
            }

            if (is_array($draftResult)) {
                $existing = $this->existingConversationForDraft($user, $draftResult);

                if ($existing instanceof Conversation) {
                    $conversation = $conversations->firstWhere('id', $existing->id) ?? $existing;
                    $chat->markRead($conversation, $user);
                    $conversation->unread_count = 0;
                    $messages = $chat->messagesFor($conversation);
                } else {
                    $draft = $draftResult;
                }
            }
        }

        return view($this->pageView(), [
            'portal' => $this->portal(),
            'prefix' => $this->prefix(),
            'vendor' => $this->portal() === 'vendor' ? $user->vendor : null,
            'conversations' => $conversations,
            'conversation' => $conversation,
            'messages' => $messages,
            'draft' => $draft,
            'unreadTotal' => $conversations->sum('unread_count'),
            'attachmentRoute' => $this->prefix().'.attachments',
        ]);
    }

    public function live(Request $request): JsonResponse
    {
        $user = $this->guardPortal($request);
        $unread = $this->chat()->unreadTotal($user);

        return $this->json(['unread' => $unread, 'count_label' => $this->countLabel($unread)]);
    }

    public function list(Request $request): JsonResponse
    {
        $user = $this->guardPortal($request);
        $chat = $this->chat();
        $conversations = $chat->conversationsFor($user);
        $unread = (int) $conversations->sum('unread_count');

        return $this->json([
            'html' => $this->listHtml($conversations),
            'unread' => $unread,
            'count_label' => $this->countLabel($unread),
            'count' => $conversations->count(),
        ]);
    }

    public function thread(Request $request, string $conversation): JsonResponse
    {
        $user = $this->guardPortal($request);
        $record = $this->findConversation($user, (int) $conversation);
        $chat = $this->chat();
        $conversations = $chat->conversationsFor($user);
        $messages = $chat->messagesFor($record);
        $unread = (int) $conversations->sum('unread_count');

        return $this->json(array_merge(
            $this->conversationMeta($record),
            [
                'conversation_id' => (int) $record->id,
                'html' => $this->threadHtml($record, $messages),
                'messages_html' => $this->messagesHtml($record, $messages),
                'list_html' => $this->listHtml($conversations, (int) $record->id),
                'latest_message_id' => (int) ($messages->last()?->id ?? 0),
                'unread_in_conversation' => $record->unreadCountFor($user),
                'unread' => $unread,
                'count_label' => $this->countLabel($unread),
                'count' => $conversations->count(),
            ],
        ));
    }

    public function draft(Request $request): JsonResponse
    {
        $user = $this->guardPortal($request);
        $draft = $this->resolveDraftFromRequest($request, $user);

        if (is_string($draft) || $draft === null) {
            return $this->json(['message' => $draft ?: 'This chat cannot be started.'], 404);
        }

        $existing = $this->existingConversationForDraft($user, $draft);

        if ($existing instanceof Conversation) {
            $chat = $this->chat();
            $conversations = $chat->conversationsFor($user);
            $messages = $chat->messagesFor($existing);
            $unread = (int) $conversations->sum('unread_count');

            return $this->json(array_merge(
                $this->conversationMeta($existing),
                [
                    'existing' => true,
                    'conversation_id' => (int) $existing->id,
                    'html' => $this->threadHtml($existing, $messages),
                    'messages_html' => $this->messagesHtml($existing, $messages),
                    'list_html' => $this->listHtml($conversations, (int) $existing->id),
                    'latest_message_id' => (int) ($messages->last()?->id ?? 0),
                    'unread_in_conversation' => $existing->unreadCountFor($user),
                    'unread' => $unread,
                    'count_label' => $this->countLabel($unread),
                    'count' => $conversations->count(),
                ],
            ));
        }

        return $this->json(array_merge($this->draftMeta($draft), [
            'existing' => false,
            'html' => $this->draftHtml($draft, true),
        ]));
    }

    public function start(SendChatMessageRequest $request): JsonResponse|RedirectResponse
    {
        $user = $this->guardPortal($request);
        $draft = $this->resolveDraftFromRequest($request, $user);

        if (is_string($draft) || $draft === null) {
            $message = $draft ?: 'This chat cannot be started.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => ['chat' => [$message]],
                ], 422);
            }

            return redirect()->route($this->prefix())->with('error', $message);
        }

        $chat = $this->chat();
        $conversation = $this->portal() === 'couple'
            ? $chat->findOrCreateForCouple($user, $draft['vendor'])
            : $chat->findOrCreateForVendorDraft($draft);

        return $this->respondWithSentMessage($request, $conversation, $user, $draft);
    }

    public function send(SendChatMessageRequest $request, string $conversation): JsonResponse|RedirectResponse
    {
        $user = $this->guardPortal($request);
        $record = $this->findConversation($user, (int) $conversation);

        return $this->respondWithSentMessage($request, $record, $user);
    }

    public function read(Request $request, string $conversation): JsonResponse|RedirectResponse
    {
        $user = $this->guardPortal($request);
        $record = $this->findConversation($user, (int) $conversation);
        $chat = $this->chat();
        $chat->markRead($record, $user);

        if ($request->expectsJson()) {
            $conversations = $chat->conversationsFor($user);
            $unread = (int) $conversations->sum('unread_count');

            return $this->json([
                'ok' => true,
                'conversation_id' => (int) $record->id,
                'unread_count' => 0,
                'unread' => $unread,
                'count_label' => $this->countLabel($unread),
                'count' => $conversations->count(),
                'list_html' => $this->listHtml($conversations, (int) $record->id),
            ]);
        }

        return back()->with('status', 'Conversation marked as read.');
    }

    public function attachment(Request $request, MessageAttachment $attachment): mixed
    {
        $user = $this->guardPortal($request);
        $attachment->loadMissing('message.conversation.vendor');
        $conversation = $attachment->message?->conversation;

        abort_unless($conversation instanceof Conversation && $conversation->isParticipant($user), 404);

        $file = $this->chat()->attachmentFile($attachment);
        $disk = Storage::disk($file['disk']);

        abort_unless($disk->exists($file['path']), 404);

        $headers = [
            'Content-Type' => $file['mime'],
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];

        if ($request->boolean('download')) {
            return $disk->download($file['path'], $file['name'], $headers);
        }

        return $disk->response($file['path'], $file['name'], $headers);
    }

    protected function respondWithSentMessage(
        SendChatMessageRequest $request,
        Conversation $conversation,
        User $user,
        ?array $draft = null,
    ): JsonResponse|RedirectResponse {
        $chat = $this->chat();
        $chat->sendMessage($conversation, $user, $request->input('body'), $request->attachmentFiles());

        $conversation->refresh()->load([
            'couple:id,name,profile_photo_path',
            'vendor:id,user_id,business_name,slug,category,location,island_wide,verification_status',
        ]);
        $messages = $chat->messagesFor($conversation);

        if ($request->expectsJson()) {
            $conversations = $chat->conversationsFor($user);
            $unread = (int) $conversations->sum('unread_count');

            return $this->json(array_merge($this->conversationMeta($conversation), [
                'ok' => true,
                'conversation_id' => (int) $conversation->id,
                'message_id' => (int) ($messages->last()?->id ?? 0),
                'html' => $this->threadHtml($conversation, $messages),
                'messages_html' => $this->messagesHtml($conversation, $messages),
                'latest_message_id' => (int) ($messages->last()?->id ?? 0),
                'list_html' => $this->listHtml($conversations, (int) $conversation->id),
                'unread' => $unread,
                'count_label' => $this->countLabel($unread),
                'count' => $conversations->count(),
            ]), 201);
        }

        return redirect()
            ->route($this->prefix(), ['conversation' => $conversation->id])
            ->with('status', 'Message sent.');
    }

    /**
     * @return array{vendor: Vendor}|array{couple: User, vendor: Vendor, booking: Booking|null, inquiry: VendorInquiry|null, source_type: 'booking'|'inquiry', reference: string}|string|null
     */
    protected function resolveDraftFromRequest(Request $request, User $user): array|string|null
    {
        $chat = $this->chat();

        if ($this->portal() === 'couple') {
            $slug = trim((string) $request->input('vendor', $request->query('vendor', '')));

            if ($slug === '') {
                return null;
            }

            $vendor = $chat->resolveCoupleDraftVendor($slug);

            return $vendor !== null
                ? ['vendor' => $vendor]
                : 'That artisan is not available for chat.';
        }

        $coupleId = (int) $request->input('couple', $request->query('couple', 0));
        $inquiryId = (int) $request->input('inquiry', $request->query('inquiry', 0));
        $bookingId = (int) $request->input('booking', $request->query('booking', 0));

        if ($coupleId <= 0) {
            return null;
        }

        $resolved = $chat->resolveVendorDraft(
            $user,
            $coupleId,
            $inquiryId > 0 ? $inquiryId : null,
            $bookingId > 0 ? $bookingId : null,
        );

        return $resolved ?? 'You can only message couples who have a booking request or inquiry with your storefront.';
    }

    /**
     * Look up an existing conversation for a resolved draft so repeat visits
     * open the existing thread instead of an empty draft.
     *
     * @param  array<string, mixed>  $draft
     */
    protected function existingConversationForDraft(User $user, array $draft): ?Conversation
    {
        $couple = $this->portal() === 'couple' ? $user : ($draft['couple'] ?? null);
        $vendor = $draft['vendor'] ?? null;

        if (! $couple instanceof User || ! $vendor instanceof Vendor) {
            return null;
        }

        return $this->chat()->findExistingConversation($couple, $vendor);
    }

    protected function findConversation(User $user, int $id): Conversation
    {
        return Conversation::query()
            ->forParticipant($user)
            ->with([
                'couple:id,name,profile_photo_path',
                'vendor:id,user_id,business_name,slug,category,location,island_wide,verification_status',
            ])
            ->findOrFail($id);
    }

    /**
     * @return array{title: string, subtitle: string}
     */
    protected function conversationMeta(Conversation $conversation): array
    {
        $title = $conversation->titleFor($this->portal());

        if ($this->portal() === 'couple') {
            $vendor = $conversation->vendor;
            $subtitle = trim(($vendor?->category_label ?? '').' · '.($vendor?->location_label ?? ''), ' ·');
            $subtitle = $subtitle !== '' ? $subtitle : 'Artisan';
        } else {
            $subtitle = 'Couple';
        }

        return ['title' => $title, 'subtitle' => $subtitle];
    }

    /**
     * @param  array<string, mixed>  $draft
     * @return array{title: string, subtitle: string}
     */
    protected function draftMeta(array $draft): array
    {
        if ($this->portal() === 'couple') {
            $vendor = $draft['vendor'];
            $subtitle = trim(($vendor->category_label ?? '').' · '.($vendor->location_label ?? ''), ' ·');

            return [
                'title' => trim((string) $vendor->business_name) ?: 'Artisan',
                'subtitle' => $subtitle !== '' ? $subtitle : 'Artisan',
            ];
        }

        $sourceType = $draft['source_type'] ?? (! empty($draft['booking']) ? 'booking' : 'inquiry');
        $reference = $draft['reference']
            ?? ($sourceType === 'booking'
                ? ($draft['booking']->reference_code ?: '#'.$draft['booking']->id)
                : ($draft['inquiry']->reference_code ?: '#'.$draft['inquiry']->id));

        return [
            'title' => trim((string) $draft['couple']->name) ?: 'Couple',
            'subtitle' => ($sourceType === 'booking' ? 'Booking ' : 'Inquiry ').$reference,
        ];
    }

    protected function listHtml($conversations, ?int $activeId = null): string
    {
        return view('partials.chat.list', [
            'conversations' => $conversations,
            'portal' => $this->portal(),
            'prefix' => $this->prefix(),
            'activeId' => $activeId,
        ])->render();
    }

    protected function messagesHtml(Conversation $conversation, $messages): string
    {
        return view('partials.chat.messages', [
            'conversation' => $conversation,
            'messages' => $messages,
            'portal' => $this->portal(),
            'attachmentRoute' => $this->prefix().'.attachments',
        ])->render();
    }

    protected function threadHtml(Conversation $conversation, $messages): string
    {
        return view('partials.chat.thread', [
            'conversation' => $conversation,
            'messages' => $messages,
            'portal' => $this->portal(),
            'prefix' => $this->prefix(),
            'attachmentRoute' => $this->prefix().'.attachments',
            'inDock' => true,
        ])->render();
    }

    protected function draftHtml(array $draft, bool $inDock = false): string
    {
        return view('partials.chat.draft', [
            'draft' => $draft,
            'portal' => $this->portal(),
            'prefix' => $this->prefix(),
            'inDock' => $inDock,
        ])->render();
    }

    protected function countLabel(int $count): string
    {
        return $count > 99 ? '99+' : (string) max(0, $count);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function json(array $payload, int $status = 200): JsonResponse
    {
        return response()->json($payload, $status)
            ->header('Cache-Control', 'no-store');
    }
}
