<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Conversation extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'couple_id',
        'vendor_id',
        'couple_last_read_message_id',
        'vendor_last_read_message_id',
        'last_message_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'couple_last_read_message_id' => 'integer',
            'vendor_last_read_message_id' => 'integer',
            'last_message_at' => 'datetime',
        ];
    }

    public function couple(): BelongsTo
    {
        return $this->belongsTo(User::class, 'couple_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany('id');
    }

    /**
     * Conversations the given couple or vendor owner participates in.
     */
    public function scopeForParticipant(Builder $query, User $user): Builder
    {
        if ($user->role === 'vendor') {
            return $query->whereHas('vendor', fn (Builder $vendorQuery) => $vendorQuery->where('user_id', $user->id));
        }

        if ($user->role === 'couple') {
            return $query->where('couple_id', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Add the participant's unread message count as `unread_count`.
     *
     * Callers must already scope the query with forParticipant() so the read
     * watermark column matches the account's side of the conversation.
     */
    public function scopeWithUnreadCount(Builder $query, User $user): Builder
    {
        if (! in_array($user->role, ['couple', 'vendor'], true)) {
            return $query->withCount(['messages as unread_count' => fn (Builder $messageQuery) => $messageQuery->whereRaw('1 = 0')]);
        }

        $readColumn = $user->role === 'vendor'
            ? 'vendor_last_read_message_id'
            : 'couple_last_read_message_id';

        return $query->withCount([
            'messages as unread_count' => function (Builder $messageQuery) use ($user, $readColumn) {
                $messageQuery
                    ->where('sender_id', '!=', $user->id)
                    ->whereRaw("messages.id > COALESCE(conversations.{$readColumn}, 0)");
            },
        ]);
    }

    /**
     * The read watermark column for the user's side of the conversation.
     */
    public function readColumnFor(User $user): ?string
    {
        if ($user->role === 'couple' && (int) $this->couple_id === (int) $user->id) {
            return 'couple_last_read_message_id';
        }

        if ($user->role === 'vendor' && (int) $this->vendor?->user_id === (int) $user->id) {
            return 'vendor_last_read_message_id';
        }

        return null;
    }

    public function isParticipant(User $user): bool
    {
        return $this->readColumnFor($user) !== null;
    }

    /**
     * Messages sent by the other participant that the user has not read yet.
     */
    public function unreadCountFor(User $user): int
    {
        $readColumn = $this->readColumnFor($user);

        if ($readColumn === null) {
            return 0;
        }

        $lastReadId = (int) ($this->{$readColumn} ?? 0);

        return $this->messages()
            ->where('sender_id', '!=', $user->id)
            ->where('id', '>', $lastReadId)
            ->count();
    }

    /**
     * Move the user's read watermark to the latest message in the conversation.
     */
    public function markReadBy(User $user): void
    {
        $readColumn = $this->readColumnFor($user);

        if ($readColumn === null) {
            return;
        }

        $latestId = (int) $this->messages()->max('id');

        if ($latestId > (int) ($this->{$readColumn} ?? 0)) {
            $this->forceFill([$readColumn => $latestId])->save();
        }
    }

    /**
     * Short plain-text preview for inbox rows.
     */
    public function previewText(int $limit = 72): string
    {
        $message = $this->relationLoaded('latestMessage')
            ? $this->latestMessage
            : $this->latestMessage()->with('attachments')->first();

        if ($message === null) {
            return 'No messages yet';
        }

        $body = trim((string) $message->body);

        if ($body !== '') {
            return Str::limit(preg_replace('/\s+/', ' ', $body) ?? $body, $limit);
        }

        $count = $message->attachments->count();

        return $count === 1 ? 'Sent an attachment' : "Sent {$count} attachments";
    }

    /**
     * Display name for the other side of the conversation.
     */
    public function titleFor(string $portal): string
    {
        if ($portal === 'vendor') {
            return trim((string) ($this->couple?->name ?? 'Couple')) ?: 'Couple';
        }

        return trim((string) ($this->vendor?->business_name ?? 'Artisan')) ?: 'Artisan';
    }
}
