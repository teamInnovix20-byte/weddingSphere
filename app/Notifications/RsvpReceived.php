<?php

namespace App\Notifications;

use App\Models\Guest;
use App\Models\GuestParty;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Sent to the couple when a household submits or updates its RSVP.
 */
class RsvpReceived extends WorkspaceNotification
{
    public const CONFIRMED = 'confirmed';

    public const DECLINED = 'declined';

    public const UPDATED = 'updated';

    /**
     * @param  list<string>  $dietary
     */
    public function __construct(
        private readonly string $household,
        private readonly string $variant,
        private readonly int $attending,
        private readonly int $declined,
        private readonly array $dietary,
        private readonly ?string $wishes,
        private readonly int $weddingId,
        private readonly int $partyId,
        private readonly string $signature,
        private readonly string $actionUrl,
    ) {
    }

    /**
     * Build the notification from the household's current guest rows.
     *
     * @param  Collection<int, Guest>  $guests
     */
    public static function fromParty(GuestParty $party, Collection $guests, string $variant): self
    {
        $dietary = $guests
            ->flatMap(fn (Guest $guest) => $guest->dietaryLabels())
            ->unique()
            ->values()
            ->all();

        $wishes = $guests
            ->pluck('wishes')
            ->filter(fn ($value) => filled($value))
            ->first();

        return new self(
            household: $party->display_name,
            variant: $variant,
            attending: $guests->where('rsvp_status', 'attending')->count(),
            declined: $guests->where('rsvp_status', 'declined')->count(),
            dietary: $dietary,
            wishes: $wishes ? Str::limit(trim($wishes), 160) : null,
            weddingId: (int) $party->wedding_id,
            partyId: (int) $party->id,
            signature: self::signatureFor($guests),
            actionUrl: route('workspace.guests', ['q' => $party->display_name]),
        );
    }

    /**
     * Fingerprint of everything an RSVP submission can change. Used to skip
     * identical resubmissions.
     *
     * @param  Collection<int, Guest>  $guests
     */
    public static function signatureFor(Collection $guests): string
    {
        $rows = $guests
            ->sortBy('id')
            ->map(fn (Guest $guest) => [
                $guest->id,
                $guest->rsvp_status,
                $guest->dietary_requirements,
                $guest->dietary_notes,
                $guest->accessibility_needs,
                $guest->transport_preference,
                $guest->wishes,
            ])
            ->values()
            ->all();

        return hash('sha256', (string) json_encode($rows));
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        $total = $this->attending + $this->declined;

        [$tag, $tone, $title] = match ($this->variant) {
            self::UPDATED => ['RSVP Updated', 'gold', "{$this->household} updated their RSVP"],
            self::DECLINED => ['Declined', 'wine', "{$this->household} declined"],
            default => ['Attending', 'green', "{$this->household} is attending"],
        };

        $body = "{$this->attending} attending, {$this->declined} declined.";

        if ($this->dietary !== []) {
            $body .= ' Dietary: '.implode(', ', $this->dietary).'.';
        }

        if ($this->wishes) {
            $body .= ' Wishes: "'.$this->wishes.'"';
        }

        return [
            'category' => self::CATEGORY_GUESTS,
            'tone' => $tone,
            'icon' => 'users',
            'tag' => $tag,
            'title' => $title,
            'body' => $body,
            'reference' => $total.' '.Str::plural('guest', $total),
            'action_label' => 'View guest list',
            'action_url' => $this->actionUrl,
            'wedding_id' => $this->weddingId,
            'meta' => [
                'party_id' => $this->partyId,
                'signature' => $this->signature,
                'attending' => $this->attending,
                'declined' => $this->declined,
            ],
        ];
    }
}
