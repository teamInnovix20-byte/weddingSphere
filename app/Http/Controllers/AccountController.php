<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Settings\ProfileController;
use App\Models\AccountActivity;
use App\Models\User;
use App\Models\Wedding;
use App\Notifications\TestNotification;
use App\Services\AccountSettingsService;
use App\Support\NotificationPreferences;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(
        private readonly AccountSettingsService $settings,
    ) {}

    /**
     * Profile & Identity Overview page (delegated to ProfileController).
     */
    public function profile(Request $request): View
    {
        return app(ProfileController::class)->show($request);
     * Ceremony types supported by weddings.ceremony_type.
     *
     * @var array<string, string>
     */
    private const CEREMONY_TYPES = [
        'poruwa' => 'Traditional Poruwa Ceremony',
        'western' => 'Western Ceremony & Gala',
        'hindu' => 'Hindu / Kovil Ceremony',
        'nikah' => 'Nikah Ceremony',
        'fusion' => 'Multi-Day Cultural Fusion',
    ];

    /**
     * District / location labels aligned with Explore Vendors and Couple Registration.
     *
     * @var array<string, string>
     */
    private const LOCATIONS = [
        'colombo' => 'Colombo',
        'negombo' => 'Negombo',
        'kalutara' => 'Kalutara & Bentota',
        'kandy' => 'Kandy',
        'galle' => 'Galle',
        'matara' => 'Matara',
        'nuwara-eliya' => 'Nuwara Eliya',
        'kurunegala' => 'Kurunegala',
        'anuradhapura' => 'Anuradhapura',
        'jaffna' => 'Jaffna',
        'trincomalee' => 'Trincomalee',
    ];

    /**
     * Profile & Identity Overview page backed by the signed-in user & active wedding.
     */
    public function profile(Request $request): View
    {
        $user = $this->user($request);
        $wedding = $user->weddings()->latest('wedding_date')->first();
        $preferences = NotificationPreferences::forUser($user);

        return view('profile.show', $this->buildProfileViewData($user, $wedding, $preferences));
    }

    /**
     * Update the signed-in user's profile, photo, and active wedding details.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $wedding = $user->weddings()->latest('wedding_date')->first();

        $validated = $request->validate([
            'name' => [$wedding ? 'nullable' : 'required', 'string', 'max:255'],
            'bride_name' => [$wedding ? 'required' : 'nullable', 'string', 'max:255'],
            'groom_name' => [$wedding ? 'required' : 'nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'venue_name' => ['nullable', 'string', 'max:255'],
            'wedding_date' => ['nullable', 'date'],
            'nekath_time' => ['nullable', 'string', 'max:60'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        DB::transaction(function () use ($request, $user, $wedding, $validated): void {
            $photoPath = $user->profile_photo_path;

            if ($request->hasFile('photo')) {
                $newPath = $request->file('photo')->store('profile-photos', 'public');
                if ($photoPath && $photoPath !== $newPath) {
                    Storage::disk('public')->delete($photoPath);
                }
                $photoPath = $newPath;
            }

            $user->email = $validated['email'];
            $user->phone = $validated['phone'] ?? null;
            $user->profile_photo_path = $photoPath;

            if ($wedding) {
                $brideFirst = Str::before(trim($validated['bride_name']), ' ');
                $groomFirst = Str::before(trim($validated['groom_name']), ' ');
                $user->name = trim($brideFirst.' & '.$groomFirst);

                $wedding->bride_name = trim($validated['bride_name']);
                $wedding->groom_name = trim($validated['groom_name']);

                if ($request->exists('venue_name')) {
                    $wedding->venue_name = filled($validated['venue_name'] ?? null)
                        ? trim((string) $validated['venue_name'])
                        : null;
                }
                if ($request->exists('wedding_date')) {
                    $wedding->wedding_date = $validated['wedding_date'] ?: null;
                }
                if ($request->exists('nekath_time')) {
                    $wedding->nekath_time = filled($validated['nekath_time'] ?? null)
                        ? trim((string) $validated['nekath_time'])
                        : null;
                }
                $wedding->save();
            } else {
                $user->name = trim((string) ($validated['name'] ?? $user->name));
            }

            $user->save();
        });

        return redirect()
            ->route('profile.show')
            ->with('status', 'Profile details updated successfully.');
    }

    /**
     * Settings pages: security | notifications | connected | billing | sessions
     * (the allowed names are checked in routes/settings.php).
     */
    public function settings(Request $request, string $section): View
    {
        $user = $this->user($request);
        $security = $this->settings->securitySettings($user);
        $currentSessionId = $request->hasSession() ? $request->session()->getId() : null;
        $sessions = $this->settings->activeSessionsFor($user, $currentSessionId);

        return view('settings.index', [
            'section' => $section,
            'user' => $user,
            'wedding' => $this->settings->activeWeddingFor($user),
            'preferences' => NotificationPreferences::forUser($user),
            'security' => $security,
            'activities' => $this->settings->recentActivitiesFor($user),
            'lastPasswordChange' => $this->settings->lastEventFor($user, AccountActivity::EVENT_PASSWORD_CHANGED),
            'lastSignIn' => $this->settings->lastEventFor($user, AccountActivity::EVENT_LOGIN_SUCCESS),
            'lastActivity' => $this->settings->lastActivityFor($user),
            'sessions' => $sessions,
            'signInHistory' => $this->settings->signInHistoryFor($user),
            'billingProfile' => $this->settings->billingProfile($user),
            'wedding' => $user instanceof User ? $user->weddings()->latest('wedding_date')->first() : null,
            'preferences' => $user instanceof User
                ? NotificationPreferences::forUser($user)
                : NotificationPreferences::defaults(),
        ]);
    }

    /**
     * Save the notification channel matrix (topic x channel).
     */
    public function updateNotificationChannels(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $channels = $request->input('channels');

        NotificationPreferences::saveChannels($user, is_array($channels) ? $channels : []);

        return redirect()
            ->route('settings.show', 'notifications')
            ->with('status', 'Notification preferences saved.');
    }

    /**
     * Save quiet-hours settings (Colombo time).
     */
    public function updateQuietHours(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        $validated = $request->validate([
            'quiet_from' => ['required', 'date_format:H:i'],
            'quiet_to' => ['required', 'date_format:H:i', 'different:quiet_from'],
        ], [
            'quiet_to.different' => 'Quiet hours need different start and end times.',
        ]);

        NotificationPreferences::saveQuietHours(
            $user,
            $request->boolean('quiet_hours_enabled'),
            (string) $validated['quiet_from'],
            (string) $validated['quiet_to'],
        );

        return redirect()
            ->route('settings.show', 'notifications')
            ->with('status', 'Quiet hours saved.');
    }

    /**
     * Save the notification contact details.
     */
    public function updateNotificationContact(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        $validated = $request->validate([
            'notify_email' => ['nullable', 'email', 'max:255'],
            'notify_phone' => ['nullable', 'string', 'max:30'],
            'notify_whatsapp' => ['nullable', 'string', 'max:30'],
            'notify_backup_email' => ['nullable', 'email', 'max:255'],
        ]);

        NotificationPreferences::saveContact($user, [
            'email' => $validated['notify_email'] ?? null,
            'phone' => $validated['notify_phone'] ?? null,
            'whatsapp' => $validated['notify_whatsapp'] ?? null,
            'backup_email' => $validated['notify_backup_email'] ?? null,
        ]);

        return redirect()
            ->route('settings.show', 'notifications')
            ->with('status', 'Notification contact details saved.');
    }

    /**
     * Send the signed-in user a real in-app test alert.
     */
    public function sendTestNotification(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        $user->notify(new TestNotification);

        return redirect()
            ->route('settings.show', 'notifications')
            ->with('status', 'Test alert sent to your notification bell.');
    }

    /**
     * Build dynamic profile view data from the signed-in user and active wedding.
     *
     * @param  array<string, mixed>  $preferences
     * @return array<string, mixed>
     */
    private function buildProfileViewData(User $user, ?Wedding $wedding, array $preferences): array
    {
        $accountCode = 'WS-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT);
        $accountUuid = 'ws-'.$user->id.'-'.Str::slug((string) ($wedding?->location ?: $user->role ?: 'lk'));
        $unreadCount = $user->unreadNotifications()->count();

        $appOn = collect($preferences['channels'] ?? [])->contains(
            fn (array $channels): bool => (bool) ($channels['app'] ?? false)
        );
        $whatsappOn = collect($preferences['channels'] ?? [])->contains(
            fn (array $channels): bool => (bool) ($channels['whatsapp'] ?? false)
        );

        $checks = [
            [
                'icon' => 'mail',
                'title' => 'Email verification',
                'note' => $user->email_verified_at
                    ? 'Verified on '.$user->email_verified_at->format('M j, Y')
                    : 'Verification email pending confirmation',
                'status' => $user->email_verified_at ? 'Verified' : 'Pending',
            ],
            [
                'icon' => 'bell',
                'title' => 'Notification routing',
                'note' => ! empty($preferences['quiet_hours']['enabled'])
                    ? 'Quiet hours active ('.$preferences['quiet_hours']['from'].' - '.$preferences['quiet_hours']['to'].')'
                    : 'Real-time workspace alerts enabled',
                'status' => $appOn ? 'Active' : 'Muted',
            ],
        ];

        $contact = $preferences['contact'] ?? [];
        $services = [
            [
                'icon' => 'mail',
                'name' => 'Primary Email',
                'note' => (string) ($contact['email'] ?: $user->email),
                'status' => $user->email_verified_at ? 'Verified' : 'Set',
                'tone' => $user->email_verified_at ? 'green' : 'gray',
            ],
            [
                'icon' => 'message',
                'name' => 'WhatsApp Alerts',
                'note' => (string) ($contact['whatsapp'] ?: ($user->phone ?: 'Not configured')),
                'status' => $whatsappOn ? 'Enabled' : 'Off',
                'tone' => $whatsappOn ? 'green' : 'gray',
            ],
            [
                'icon' => 'bell',
                'name' => 'In-App Notifications',
                'note' => $unreadCount > 0 ? $unreadCount.' unread '.Str::plural('alert', $unreadCount) : 'All caught up',
                'status' => $appOn ? 'Active' : 'Off',
                'tone' => $appOn ? 'green' : 'gray',
            ],
            [
                'icon' => 'phone',
                'name' => 'Mobile Contact',
                'note' => (string) ($contact['phone'] ?: ($user->phone ?: 'Add a mobile number')),
                'status' => ($contact['phone'] || $user->phone) ? 'Saved' : 'Missing',
                'tone' => ($contact['phone'] || $user->phone) ? 'green' : 'gold',
            ],
        ];

        $lastUpdated = $user->updated_at;
        if ($wedding?->updated_at && (! $lastUpdated || $wedding->updated_at->gt($lastUpdated))) {
            $lastUpdated = $wedding->updated_at;
        }

        if (! $wedding) {
            return [
                'user' => $user,
                'wedding' => null,
                'accountCode' => $accountCode,
                'accountUuid' => $accountUuid,
                'heroTitle' => $user->name,
                'ceremonyLabel' => ucfirst((string) $user->role).' Account',
                'weddingDateLabel' => $user->email,
                'countdownLabel' => $user->email_verified_at ? 'Verified Member' : 'Active Account',
                'nekathLabel' => ucfirst((string) $user->role),
                'nekathCaption' => 'Account Role',
                'locationLabel' => 'Sri Lanka',
                'venueDisplay' => 'No active wedding attached',
                'faces' => [[
                    'photoUrl' => $user->profile_photo_url,
                    'initials' => $this->initialsFor($user->name),
                    'alt' => $user->name,
                ]],
                'stats' => [
                    ['icon' => 'users', 'label' => 'Account Role', 'value' => ucfirst((string) $user->role), 'sub' => 'Workspace profile', 'subClass' => 'is-green'],
                    ['icon' => 'shield-check', 'label' => 'Email Status', 'value' => $user->email_verified_at ? 'Verified' : 'Unverified', 'sub' => $user->email, 'subClass' => $user->email_verified_at ? 'is-green' : ''],
                    ['icon' => 'bell', 'label' => 'Unread Alerts', 'value' => (string) $unreadCount, 'sub' => 'Notification center', 'subClass' => ''],
                    ['icon' => 'calendar', 'label' => 'Member Since', 'value' => $user->created_at?->format('M Y') ?? 'Active', 'sub' => 'WeddingSphere member', 'subClass' => ''],
                ],
                'people' => [[
                    'photoUrl' => $user->profile_photo_url,
                    'initials' => $this->initialsFor($user->name),
                    'name' => $user->name,
                    'role' => ucfirst((string) $user->role),
                    'roleTone' => 'gold',
                    'preferred' => 'Primary account holder',
                    'email' => $user->email,
                    'phone' => $user->phone ?: 'Not provided',
                    'leftLabel' => 'Account ID',
                    'leftVal' => $accountCode,
                    'leftNote' => 'Registered profile',
                    'rightLabel' => 'Verification',
                    'rightVal' => $user->email_verified_at ? 'Verified' : 'Active',
                    'rightNote' => 'Role: '.ucfirst((string) $user->role),
                    'locTitle' => 'Profile Status',
                    'locBadge' => 'Sri Lanka',
                    'locText' => 'Manage account contact details and preferences from this console.',
                    'tags' => array_values(array_filter([
                        ucfirst((string) $user->role).' Portal',
                        $user->phone ? 'Phone added' : null,
                    ])),
                    'footIcon' => 'circle-check',
                    'footText' => $user->email_verified_at
                        ? 'Email verified '.$user->email_verified_at->format('M j, Y')
                        : 'Email verification pending',
                ]],
                'ceremony' => [
                    ['label' => 'Account Name', 'value' => $user->name, 'note' => 'Used across WeddingSphere'],
                    ['label' => 'Primary Email', 'value' => $user->email, 'note' => 'Used for sign-in and alerts'],
                ],
                'checks' => $checks,
                'services' => $services,
                'lastUpdated' => $lastUpdated,
            ];
        }

        $brideName = trim((string) ($wedding->bride_name ?: $user->name));
        $groomName = trim((string) ($wedding->groom_name ?: 'Partner'));
        $heroTitle = ($wedding->bride_name && $wedding->groom_name)
            ? $brideName.' & '.$groomName
            : ($wedding->title ?: $user->name);

        $ceremonyLabel = self::CEREMONY_TYPES[$wedding->ceremony_type]
            ?? Str::headline((string) ($wedding->ceremony_type ?: 'Wedding Celebration'));

        $locationLabel = self::LOCATIONS[$wedding->location]
            ?? Str::headline((string) ($wedding->location ?: 'Sri Lanka'));

        $venueName = trim((string) ($wedding->venue_name ?? ''));
        $venueDisplay = $venueName !== ''
            ? (Str::contains(Str::lower($venueName), Str::lower($locationLabel)) ? $venueName : $venueName.', '.$locationLabel)
            : $locationLabel;

        $totalGuests = $wedding->guests()->count();
        $attendingGuests = $wedding->guests()->where('rsvp_status', 'attending')->count();
        $totalParties = $wedding->guestParties()->count();
        $targetGuests = (int) ($wedding->guest_count_target ?: $totalGuests);
        $rsvpPercent = $totalGuests > 0 ? (int) round(($attendingGuests / $totalGuests) * 100) : 0;

        $confirmedVendors = $user->vendorInquiries()->where('status', 'confirmed')->count();
        $pendingVendors = $user->vendorInquiries()->where('status', 'new')->count();

        $budgetFormatted = $wedding->total_budget !== null
            ? ($wedding->currency ?? 'LKR').' '.number_format((float) $wedding->total_budget, 0)
            : 'Not set';

        $countdownLabel = ucfirst((string) ($wedding->status ?? 'active'));
        if ($wedding->wedding_date) {
            $days = (int) now()->startOfDay()->diffInDays($wedding->wedding_date->copy()->startOfDay(), false);
            $countdownLabel = match (true) {
                $days > 0 => $days.' '.Str::plural('day', $days).' to go',
                $days === 0 => 'Today is your wedding day',
                default => abs($days).' '.Str::plural('day', abs($days)).' ago',
            };
        }

        $stats = [
            [
                'icon' => 'users',
                'label' => 'Booked Vendors',
                'value' => $confirmedVendors.' '.Str::plural('Vendor', $confirmedVendors),
                'sub' => $pendingVendors > 0
                    ? $pendingVendors.' pending '.Str::plural('inquiry', $pendingVendors)
                    : ($confirmedVendors > 0 ? 'All confirmed' : 'No inquiries yet'),
                'subClass' => $confirmedVendors > 0 ? 'is-green' : '',
            ],
            [
                'icon' => 'wallet',
                'label' => 'Planned Budget',
                'value' => $budgetFormatted,
                'sub' => ($wedding->currency ?? 'LKR').' total celebration budget',
                'subClass' => '',
            ],
            [
                'icon' => 'user-check',
                'label' => 'Guest Replies',
                'value' => $totalGuests > 0 ? "{$attendingGuests} / {$totalGuests}" : "0 / {$targetGuests}",
                'sub' => $totalGuests > 0
                    ? "{$rsvpPercent}% attending ({$totalParties} ".Str::plural('household', $totalParties).')'
                    : ($targetGuests > 0 ? "Target: {$targetGuests} guests" : 'No guests added yet'),
                'subClass' => $attendingGuests > 0 ? 'is-green' : '',
                'bar' => $totalGuests > 0 ? $rsvpPercent : null,
            ],
            [
                'icon' => 'list-checks',
                'label' => 'Wedding Status',
                'value' => ucfirst((string) ($wedding->status ?? 'active')),
                'sub' => $countdownLabel,
                'subClass' => 'is-green',
            ],
        ];

        $people = [
            [
                'photoUrl' => $user->profile_photo_url,
                'initials' => $this->initialsFor($brideName),
                'name' => $brideName,
                'role' => 'Bride',
                'roleTone' => 'gold',
                'preferred' => Str::before($brideName, ' ').' • Primary account holder',
                'email' => $user->email,
                'phone' => $user->phone ?: 'Not provided',
                'leftLabel' => 'Account ID',
                'leftVal' => $accountCode,
                'leftNote' => 'Signed-in couple profile',
                'rightLabel' => 'Approval Role',
                'rightVal' => 'Main Approver',
                'rightNote' => 'Manages workspace & profile',
                'locTitle' => 'Ceremony Location',
                'locBadge' => $locationLabel,
                'locText' => $venueDisplay,
                'tags' => array_values(array_filter([
                    $ceremonyLabel,
                    $wedding->theme ?: null,
                ])),
                'footIcon' => 'circle-check',
                'footText' => $user->email_verified_at
                    ? 'Email verified '.$user->email_verified_at->format('M j, Y')
                    : 'Email verification pending',
            ],
            [
                'photoUrl' => null,
                'initials' => $this->initialsFor($groomName),
                'name' => $groomName,
                'role' => 'Groom',
                'roleTone' => 'gray',
                'preferred' => Str::before($groomName, ' ').' • Co-planner',
                'email' => (string) ($contact['backup_email'] ?: $user->email),
                'phone' => (string) ($contact['whatsapp'] ?: ($user->phone ?: 'Not provided')),
                'leftLabel' => 'Guest Target',
                'leftVal' => $targetGuests > 0 ? $targetGuests.' Guests' : 'Not set',
                'leftNote' => $totalParties.' '.Str::plural('household', $totalParties).' in list',
                'rightLabel' => 'Co-Planner Role',
                'rightVal' => 'Joint Planner',
                'rightNote' => 'Shared couple itinerary',
                'locTitle' => 'Ceremony Schedule',
                'locBadge' => $wedding->wedding_date ? $wedding->wedding_date->format('M j, Y') : 'Date TBD',
                'locText' => $wedding->nekath_time
                    ? 'Nekath: '.$wedding->nekath_time.' • '.$venueDisplay
                    : $venueDisplay,
                'tags' => array_values(array_filter([
                    $wedding->nekath_time ? 'Nekath '.$wedding->nekath_time : null,
                    $targetGuests > 0 ? $targetGuests.' Target Guests' : null,
                    ucfirst((string) ($wedding->currency ?? 'LKR')).' Budget',
                ])),
                'footIcon' => 'shield-check',
                'footText' => 'Linked to '.($wedding->title ?: $heroTitle),
            ],
        ];

        $ceremony = [
            [
                'label' => 'Wedding Theme',
                'value' => $wedding->theme ?: 'Custom Wedding Style',
                'note' => $ceremonyLabel,
            ],
            [
                'label' => 'Venue & District',
                'value' => $venueDisplay,
                'note' => $locationLabel.' • '.ucfirst((string) ($wedding->status ?? 'active')).' plan',
            ],
            [
                'label' => 'Guest Planning Target',
                'value' => $targetGuests > 0 ? $targetGuests.' Guests' : 'Not specified',
                'note' => $totalGuests.' added across '.$totalParties.' '.Str::plural('household', $totalParties),
            ],
            [
                'label' => 'Ceremony Date & Nekath',
                'value' => $wedding->wedding_date ? $wedding->wedding_date->format('M j, Y') : 'Date TBD',
                'note' => $wedding->nekath_time ? 'Auspicious time: '.$wedding->nekath_time : 'No auspicious time set',
            ],
        ];

        return [
            'user' => $user,
            'wedding' => $wedding,
            'accountCode' => $accountCode,
            'accountUuid' => $accountUuid,
            'heroTitle' => $heroTitle,
            'ceremonyLabel' => $ceremonyLabel,
            'weddingDateLabel' => $wedding->wedding_date ? $wedding->wedding_date->format('M j, Y') : 'Date TBD',
            'countdownLabel' => $countdownLabel,
            'nekathLabel' => $wedding->nekath_time ?: 'Not set',
            'nekathCaption' => 'Auspicious Time',
            'locationLabel' => $locationLabel,
            'venueDisplay' => $venueDisplay,
            'faces' => [
                [
                    'photoUrl' => $user->profile_photo_url,
                    'initials' => $this->initialsFor($brideName),
                    'alt' => $brideName,
                ],
                [
                    'photoUrl' => null,
                    'initials' => $this->initialsFor($groomName),
                    'alt' => $groomName,
                ],
            ],
            'stats' => $stats,
            'people' => $people,
            'ceremony' => $ceremony,
            'checks' => $checks,
            'services' => $services,
            'lastUpdated' => $lastUpdated,
        ];
    }

    private function initialsFor(string $name): string
    {
        $initials = collect(explode(' ', trim($name)))
            ->filter()
            ->take(2)
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : 'WS';
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
