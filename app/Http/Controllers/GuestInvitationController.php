<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitRsvpRequest;
use App\Invitations\InvitationDesignService;
use App\Models\Guest;
use App\Models\GuestParty;
use App\Notifications\RsvpReceived;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Public pages a wedding GUEST opens from their personal invitation link (no sign-in).
 */
class GuestInvitationController extends Controller
{
    public function __construct(private readonly InvitationDesignService $designs)
    {
    }

    /**
     * Personalized invitation + RSVP portal for one household.
     */
    public function show(string $token): View|RedirectResponse
    {
        $party = $this->findParty($token);

        if (! $party) {
            return redirect()->route('guest.invitation.expired');
        }

        $party->load([
            'wedding',
            'guests' => fn ($query) => $query->with('table')->orderBy('sort_order')->orderBy('id'),
        ]);

        $this->recordOpen($party);

        $schema = $this->designs->schemaFor($party->wedding);

        return view(
            'workspace.guest.invitation',
            array_merge(
                $this->designs->viewData($party->wedding, $schema, $party, false),
                ['submitted' => (bool) session('rsvp_submitted', false)]
            )
        );
    }

    /**
     * Persist the household RSVP decision.
     */
    public function submit(SubmitRsvpRequest $request, string $token): RedirectResponse
    {
        $party = $this->findParty($token);

        if (! $party) {
            return redirect()->route('guest.invitation.expired');
        }

        $validated = $request->validated();
        $attending = $validated['attending'] === 'yes';
        $guestAnswers = $validated['guests'];
        $partyGuestIds = $party->guests()->pluck('id')->all();

        $unknown = array_diff(array_keys($guestAnswers), $partyGuestIds);

        if ($unknown !== []) {
            abort(422, 'One or more guests do not belong to this invitation.');
        }

        $alreadyResponded = $party->guests()->whereNotNull('responded_at')->exists();

        DB::transaction(function () use ($party, $attending, $guestAnswers, $validated) {
            foreach ($party->guests as $guest) {
                $answer = $guestAnswers[$guest->id] ?? null;

                if (! $attending) {
                    $guest->update([
                        'rsvp_status' => 'declined',
                        'responded_at' => now(),
                    ]);

                    continue;
                }

                $status = $answer['status'] ?? 'declined';

                $guest->update([
                    'rsvp_status' => $status,
                    'responded_at' => now(),
                    'dietary_requirements' => $status === 'attending'
                        ? collect($answer['dietary_requirements'] ?? [])
                            ->filter(fn ($tag) => array_key_exists($tag, Guest::DIETARY_OPTIONS))
                            ->unique()
                            ->values()
                            ->all() ?: null
                        : $guest->dietary_requirements,
                    'dietary_notes' => $answer['dietary_notes'] ?? null,
                    'accessibility_needs' => $answer['accessibility_needs'] ?? null,
                    'transport_preference' => $status === 'attending'
                        ? ($validated['transport_preference'] ?? null)
                        : null,
                    'wishes' => $validated['wishes'] ?? null,
                ]);
            }
        });

        $this->notifyOwnerOfRsvp($party, $alreadyResponded);

        return redirect()
            ->route('guest.invitation', ['token' => $token])
            ->with('rsvp_submitted', true);
    }

    /**
     * Let the couple know an RSVP was submitted or changed. Identical
     * resubmissions do not create a duplicate notification.
     */
    private function notifyOwnerOfRsvp(GuestParty $party, bool $alreadyResponded): void
    {
        $party->loadMissing('wedding.user');
        $owner = $party->wedding?->user;

        if (! $owner) {
            return;
        }

        $guests = $party->guests()->get();
        $signature = RsvpReceived::signatureFor($guests);

        $previous = $owner->notifications()
            ->where('type', RsvpReceived::class)
            ->where('data->meta->party_id', $party->id)
            ->get();

        if ($previous->contains(fn ($notification) => ($notification->data['meta']['signature'] ?? null) === $signature)) {
            return;
        }

        $attending = $guests->where('rsvp_status', 'attending')->count();

        $variant = ($alreadyResponded || $previous->isNotEmpty())
            ? RsvpReceived::UPDATED
            : ($attending > 0 ? RsvpReceived::CONFIRMED : RsvpReceived::DECLINED);

        $owner->notify(RsvpReceived::fromParty($party, $guests, $variant));
    }

    /**
     * Friendly fallback for a missing or cancelled token.
     */
    public function expired(?string $token = null): View
    {
        return view('workspace.guest.expired');
    }

    /**
     * Resolve a guest party by its invitation token.
     */
    private function findParty(string $token): ?GuestParty
    {
        return GuestParty::query()
            ->where('invitation_token', $token)
            ->first();
    }

    /**
     * Track that the guest opened their digital invitation.
     */
    private function recordOpen(GuestParty $party): void
    {
        $party->forceFill([
            'opened_count' => $party->opened_count + 1,
            'last_opened_at' => now(),
            'dispatch_status' => in_array($party->dispatch_status, ['sent', 'delivered'], true)
                ? 'opened'
                : $party->dispatch_status,
        ])->save();
    }

}
