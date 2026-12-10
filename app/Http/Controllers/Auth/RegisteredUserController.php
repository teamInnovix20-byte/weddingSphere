<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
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
     * District / location options aligned with Explore Vendors.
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
     * Display the Bride & Groom registration form.
     */
    public function create(): View
    {
        return view('auth.register', [
            'ceremonyTypes' => self::CEREMONY_TYPES,
            'locations' => self::LOCATIONS,
        ]);
    }

    /**
     * Validate and create the couple's User and linked Wedding record.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bride_name' => ['required', 'string', 'max:120'],
            'groom_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'wedding_date' => ['nullable', 'date', 'after_or_equal:today'],
            'ceremony_type' => ['required', Rule::in(array_keys(self::CEREMONY_TYPES))],
            'location' => ['nullable', Rule::in(array_keys(self::LOCATIONS))],
            'venue_name' => ['nullable', 'string', 'max:255'],
            'guest_count_target' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'total_budget' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
        ], [
            'bride_name.required' => 'Please enter the bride\'s name.',
            'groom_name.required' => 'Please enter the groom\'s name.',
            'email.required' => 'Please enter your account email.',
            'email.unique' => 'An account with this email already exists.',
            'phone.required' => 'Please enter a contact phone number.',
            'wedding_date.after_or_equal' => 'Wedding date cannot be in the past.',
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $coupleName = trim($validated['bride_name']).' & '.trim($validated['groom_name']);

            $user = User::create([
                'name' => $coupleName,
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'role' => 'couple',
            ]);

            $user->weddings()->create([
                'title' => "{$coupleName}'s Wedding",
                'bride_name' => trim($validated['bride_name']),
                'groom_name' => trim($validated['groom_name']),
                'wedding_date' => $validated['wedding_date'] ?? null,
                'ceremony_type' => $validated['ceremony_type'],
                'location' => $validated['location'] ?? null,
                'venue_name' => $validated['venue_name'] ?? null,
                'guest_count_target' => (int) ($validated['guest_count_target'] ?? 0),
                'total_budget' => (float) ($validated['total_budget'] ?? 0),
                'currency' => 'LKR',
                'status' => 'planning',
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('workspace.overview');
    }
}
