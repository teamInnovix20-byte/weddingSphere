<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfilePhotoRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\AccountActivity;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingMember;
use App\Services\AccountActivityLogger;
use App\Services\AccountSettingsService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function __construct(
        private readonly AccountSettingsService $settings,
        private readonly AccountActivityLogger $activity,
    ) {}

    /**
     * Profile & Identity Overview driven by the signed-in account's real data.
     */
    public function show(Request $request): View
    {
        $user = $this->user($request);
        $wedding = $this->settings->activeWeddingFor($user);
        $members = $wedding
            ? $this->settings->ensureWeddingMembers($wedding)
            : new Collection;

        return view('profile.show', [
            'user' => $user,
            'wedding' => $wedding,
            'members' => $members,
            'stats' => $this->statsFor($user, $wedding),
            'coupleNames' => $this->coupleNames($user, $wedding, $members),
            'ceremonyLabel' => $this->ceremonyLabel($wedding),
            'daysToGo' => $this->daysToGo($wedding),
        ]);
    }

    /**
     * Update the account, wedding details and couple member details.
     */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $this->user($request);
        $validated = $request->validated();
        $oldEmail = (string) $user->email;
        $newEmail = Str::lower(trim((string) $validated['email']));
        $emailChanged = $newEmail !== Str::lower($oldEmail);

        DB::transaction(function () use ($user, $validated, $newEmail, $emailChanged): void {
            $user->name = trim((string) $validated['name']);
            $user->phone = $this->nullableString($validated['phone'] ?? null);

            if ($emailChanged) {
                $user->email = $newEmail;
                $user->email_verified_at = null;
            }

            $user->save();

            if ($user->role === 'couple') {
                $this->saveWeddingAndMembers($user, $validated);
            }
        });

        if ($emailChanged) {
            $this->activity->log($user, AccountActivity::EVENT_EMAIL_CHANGED, [
                'from' => $oldEmail,
                'to' => $newEmail,
            ]);
        }

        $this->activity->log($user, AccountActivity::EVENT_PROFILE_UPDATED);

        return redirect()
            ->route('profile.show')
            ->with('status', 'Profile updated.');
    }

    /**
     * Upload and store a new profile photo on the public disk.
     */
    public function updatePhoto(UpdateProfilePhotoRequest $request): RedirectResponse
    {
        $user = $this->user($request);
        $oldPath = $user->profile_photo_path;
        $newPath = $request->file('photo')->store('profile-photos', 'public');

        $user->profile_photo_path = $newPath;
        $user->save();

        if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $newPath) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->activity->log($user, AccountActivity::EVENT_PROFILE_PHOTO_UPDATED);

        return redirect()
            ->route('profile.show')
            ->with('status', 'Profile photo updated.');
    }

    /**
     * Remove the stored profile photo.
     */
    public function destroyPhoto(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $oldPath = $user->profile_photo_path;

        if (is_string($oldPath) && $oldPath !== '') {
            Storage::disk('public')->delete($oldPath);
        }

        $user->profile_photo_path = null;
        $user->save();

        $this->activity->log($user, AccountActivity::EVENT_PROFILE_PHOTO_REMOVED);

        return redirect()
            ->route('profile.show')
            ->with('status', 'Profile photo removed.');
    }

    /**
     * Download the signed-in user's profile, wedding and member data as JSON.
     */
    public function download(Request $request): StreamedResponse
    {
        $user = $this->user($request);
        $wedding = $this->settings->activeWeddingFor($user);
        $members = $wedding
            ? $this->settings->ensureWeddingMembers($wedding)
            : new Collection;

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'account_status' => $user->account_status,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'wedding' => $wedding ? [
                'id' => $wedding->id,
                'title' => $wedding->title,
                'bride_name' => $wedding->bride_name,
                'groom_name' => $wedding->groom_name,
                'wedding_date' => $wedding->wedding_date?->toDateString(),
                'nekath_time' => $wedding->nekath_time,
                'ceremony_type' => $wedding->ceremony_type,
                'venue_name' => $wedding->venue_name,
                'location' => $wedding->location,
                'theme' => $wedding->theme,
                'guest_count_target' => $wedding->guest_count_target,
                'total_budget' => (string) $wedding->total_budget,
                'currency' => $wedding->currency,
                'status' => $wedding->status,
                'notes' => $wedding->notes,
            ] : null,
            'members' => $members->map(fn (WeddingMember $member): array => [
                'id' => $member->id,
                'role' => $member->role,
                'full_name' => $member->full_name,
                'preferred_name' => $member->preferred_name,
                'email' => $member->email,
                'phone' => $member->phone,
                'nic_number' => $member->nic_number,
                'nic_verified_at' => $member->nic_verified_at?->toIso8601String(),
                'province' => $member->province,
                'address' => $member->address,
                'dress_preferences' => $member->dress_preferences ?? [],
                'dietary_preferences' => $member->dietary_preferences ?? [],
                'payment_authority' => $member->payment_authority,
            ])->values()->all(),
        ];

        $filename = 'weddingsphere-profile-'.$user->id.'.json';

        return response()->streamDownload(function () use ($payload): void {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    /**
     * Persist wedding columns and member detail rows inside the caller's transaction.
     *
     * @param  array<string, mixed>  $validated
     */
    private function saveWeddingAndMembers(User $user, array $validated): void
    {
        $brideName = trim((string) ($validated['bride_name'] ?? ''));
        $groomName = trim((string) ($validated['groom_name'] ?? ''));
        $wedding = $this->settings->activeWeddingFor($user);

        if (! $wedding instanceof Wedding) {
            $coupleName = trim($brideName.' & '.$groomName);

            $wedding = $user->weddings()->create([
                'title' => $coupleName !== '' ? $coupleName."'s Wedding" : $user->name."'s Wedding",
                'currency' => 'LKR',
                'status' => 'planning',
            ]);
        }

        $wedding->fill([
            'bride_name' => $brideName !== '' ? $brideName : null,
            'groom_name' => $groomName !== '' ? $groomName : null,
            'wedding_date' => $this->nullableString($validated['wedding_date'] ?? null),
            'venue_name' => $this->nullableString($validated['venue_name'] ?? null),
            'location' => $this->nullableString($validated['location'] ?? null),
            'theme' => $this->nullableString($validated['theme'] ?? null),
            'notes' => $this->nullableString($validated['notes'] ?? null),
        ]);
        $wedding->save();

        $members = $this->settings->ensureWeddingMembers($wedding);
        $memberInput = is_array($validated['members'] ?? null) ? $validated['members'] : [];

        foreach ($members as $member) {
            if (in_array($member->role, [WeddingMember::ROLE_BRIDE, WeddingMember::ROLE_GROOM], true)) {
                $member->full_name = $member->role === WeddingMember::ROLE_BRIDE ? $brideName : $groomName;
            }

            $input = $memberInput[(string) $member->id] ?? $memberInput[$member->id] ?? null;

            if (is_array($input)) {
                $member->preferred_name = $this->nullableString($input['preferred_name'] ?? null);
                $member->email = $this->nullableString($input['email'] ?? null);
                $member->phone = $this->nullableString($input['phone'] ?? null);
                $member->nic_number = $this->nullableString($input['nic_number'] ?? null);
                $member->province = $this->nullableString($input['province'] ?? null);
                $member->address = $this->nullableString($input['address'] ?? null);
                $member->dress_preferences = $this->splitTags($input['dress_preferences'] ?? null);
                $member->dietary_preferences = $this->splitTags($input['dietary_preferences'] ?? null);
                $member->payment_authority = $this->nullableString($input['payment_authority'] ?? null)
                    ?? WeddingMember::AUTHORITY_NONE;
            }

            $member->save();
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function statsFor(User $user, ?Wedding $wedding): array
    {
        $bookedVendors = $user->vendorInquiries()->where('status', 'confirmed')->count();

        $guestTotal = $wedding ? $wedding->guests()->count() : 0;
        $attending = $wedding ? $wedding->guests()->where('rsvp_status', 'attending')->count() : 0;
        $pending = $wedding ? $wedding->guests()->where('rsvp_status', 'pending')->count() : 0;

        return [
            [
                'icon' => 'users',
                'label' => 'Booked Vendors',
                'value' => $bookedVendors.' '.($bookedVendors === 1 ? 'Vendor' : 'Vendors'),
                'sub' => $bookedVendors > 0 ? 'Confirmed inquiries' : 'No confirmed vendors yet',
                'subClass' => $bookedVendors > 0 ? 'is-green' : '',
            ],
            [
                'icon' => 'wallet',
                'label' => 'Money in Escrow',
                'value' => 'LKR 0',
                'sub' => 'Online payments are not connected yet',
                'subClass' => '',
            ],
            [
                'icon' => 'user-check',
                'label' => 'Guest Replies',
                'value' => $attending.' / '.$guestTotal,
                'sub' => $guestTotal > 0
                    ? $attending.' attending'.($pending > 0 ? ' • '.$pending.' awaiting' : '')
                    : 'No guests invited yet',
                'subClass' => $attending > 0 ? 'is-green' : '',
            ],
            [
                'icon' => 'list-checks',
                'label' => 'Checklist Progress',
                'value' => '0%',
                'sub' => 'Checklist coming soon',
                'subClass' => '',
                'bar' => 0,
            ],
        ];
    }

    /**
     * @param  Collection<int, WeddingMember>  $members
     */
    private function coupleNames(User $user, ?Wedding $wedding, Collection $members): string
    {
        $names = $members->pluck('full_name')->filter()->values();

        if ($names->isNotEmpty()) {
            return $names->take(2)->implode(' & ');
        }

        if ($wedding) {
            $weddingNames = array_values(array_filter([
                trim((string) $wedding->bride_name),
                trim((string) $wedding->groom_name),
            ]));

            if ($weddingNames !== []) {
                return implode(' & ', $weddingNames);
            }
        }

        return (string) $user->name;
    }

    private function ceremonyLabel(?Wedding $wedding): ?string
    {
        if (! $wedding) {
            return null;
        }

        return match ($wedding->ceremony_type) {
            'poruwa' => 'Poruwa Ceremony',
            'western' => 'Western Ceremony & Gala',
            'hindu' => 'Hindu / Kovil Ceremony',
            'nikah' => 'Nikah Ceremony',
            'fusion' => 'Multi-Day Cultural Fusion',
            default => $wedding->ceremony_type
                ? ucfirst(str_replace('_', ' ', (string) $wedding->ceremony_type))
                : null,
        };
    }

    private function daysToGo(?Wedding $wedding): ?int
    {
        if (! $wedding || ! $wedding->wedding_date) {
            return null;
        }

        $today = now()->startOfDay();
        $date = $wedding->wedding_date->copy()->startOfDay();

        if ($date->lt($today)) {
            return null;
        }

        return (int) $today->diffInDays($date);
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * @return list<string>
     */
    private function splitTags(mixed $value): array
    {
        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map(static fn (string $tag): string => trim($tag), explode(',', $value)),
            static fn (string $tag): bool => $tag !== '',
        )));
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
