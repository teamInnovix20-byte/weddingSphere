<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitRsvpRequest;
use App\Models\Guest;
use App\Models\GuestParty;
use App\Models\Wedding;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Public pages a wedding GUEST opens from their personal invitation link (no sign-in).
 */
class GuestInvitationController extends Controller
{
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

        return view('workspace.guest.rsvp', [
            'party' => $party,
            'wedding' => $party->wedding,
            'guests' => $party->guests,
            'itinerary' => $this->itinerary($party->wedding),
            'dietaryOptions' => Guest::DIETARY_OPTIONS,
            'transportOptions' => Guest::TRANSPORT_OPTIONS,
            'submitted' => (bool) session('rsvp_submitted', false),
        ]);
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

        return redirect()
            ->route('guest.invitation', ['token' => $token])
            ->with('rsvp_submitted', true);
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

    /**
     * Ceremony schedule shown on the invitation.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: string, 4: bool}>
     */
    private function itinerary(Wedding $wedding): array
    {
        $venue = $wedding->venue_name ?: 'The Grand Heritage Pavilion';
        $nekath = $wedding->nekath_time ?: '09:24 AM';

        return [
            ['08:45 AM', 'Highland Verandah', 'Magul Bera & Guest Reception', 'Ceremonial welcome with traditional Kandyan drummers and aromatic Ceylon Silver Tip tea.', false],
            [$nekath, 'Subha Nekatha', 'Traditional Poruwa Rituals', 'Chanting of Jayamangala Gatha, exchange of rings, tying of the sacred Nuptial thread (Nool Banda), and water blessing.', true],
            ['11:30 AM', 'The Cedar Dining Hall', 'Nuptial Feast & Champagne Toast', 'Royal Sri Lankan banquet curated with highland ingredients, traditional sweetmeats, and vintage champagne toasts.', false],
            ['06:30 PM', $venue, 'Evening Gala & Traditional Baila', 'Formal ballroom dancing followed by acoustic cello ensembles and late-night celebratory Baila.', false],
        ];
    }
}
