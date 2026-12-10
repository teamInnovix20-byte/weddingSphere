<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class VendorRegistrationController extends Controller
{
    /**
     * Primary district / service coverage options.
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
        'islandwide' => 'Islandwide Coverage',
    ];

    /**
     * Display the Vendor onboarding registration page.
     */
    public function create(): View
    {
        return view('vendor.register', [
            'classifications' => Vendor::CLASSIFICATIONS,
            'locations' => self::LOCATIONS,
        ]);
    }

    /**
     * Validate and create the vendor's User and Vendor records, then sign them in.
     */
    public function store(Request $request): RedirectResponse
    {
        $vendorType = $request->input('vendor_type', 'portfolio');
        $allowedCategories = array_keys(Vendor::CLASSIFICATIONS[$vendorType]['categories'] ?? []);

        $validated = $request->validate([
            'vendor_type' => ['required', Rule::in(array_keys(Vendor::CLASSIFICATIONS))],
            'category' => ['required', Rule::in($allowedCategories)],
            'business_name' => ['required', 'string', 'max:180'],
            'name' => ['required', 'string', 'max:120'],
            'location' => ['required', Rule::in(array_keys(self::LOCATIONS))],
            'price_min' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'phone' => ['required', 'string', 'max:30'],
            'br_number' => ['required', 'string', 'max:64'],
            'verification_doc' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'starter_samples' => ['nullable', 'array', 'max:5'],
            'starter_samples.*' => ['image', 'mimes:jpg,jpeg,png', 'max:4096'],
            'description' => ['required', 'string', 'max:600'],
            'specialties' => ['nullable', 'array', 'max:10'],
            'specialties.*' => ['string', 'max:80'],
            'service_specs' => ['nullable', 'string', 'max:500'],
            'delivery_available' => ['nullable', 'boolean'],
            'setup_included' => ['nullable', 'boolean'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::defaults()],
            'terms_accepted' => ['accepted'],
        ], [
            'vendor_type.required' => 'Please select a vendor classification.',
            'category.required' => 'Please choose a primary category for your business.',
            'category.in' => 'The selected category does not match the chosen vendor classification.',
            'business_name.required' => 'Please enter your registered trade or brand name.',
            'name.required' => 'Please enter the owner or primary contact name.',
            'location.required' => 'Please choose your primary operating location.',
            'price_min.required' => 'Please enter your starting package or rental rate in LKR.',
            'phone.required' => 'Please enter your business phone or WhatsApp number.',
            'br_number.required' => 'Please enter your Business Registration (BR) number or NIC.',
            'starter_samples.max' => 'You can upload up to 5 starter sample images during registration.',
            'description.required' => 'Please provide a brief business pitch for couples.',
            'email.unique' => 'An account with this email already exists.',
            'terms_accepted.accepted' => 'You must agree to the WeddingSphere Vendor Code of Conduct.',
        ]);

        $verificationDocPath = $request->hasFile('verification_doc')
            ? $request->file('verification_doc')->store('vendor-docs', 'public')
            : null;

        $samplePaths = [];
        if ($request->hasFile('starter_samples')) {
            foreach ($request->file('starter_samples') as $sampleFile) {
                $samplePaths[] = $sampleFile->store('vendor-samples', 'public');
            }
        }

        $user = DB::transaction(function () use ($validated, $verificationDocPath, $samplePaths): User {
            $user = User::create([
                'name' => trim($validated['name']),
                'email' => $validated['email'],
                'phone' => trim($validated['phone']),
                'password' => Hash::make($validated['password']),
                'role' => 'vendor',
            ]);

            $slug = $this->uniqueSlug($validated['business_name']);

            $deliverySetup = $validated['vendor_type'] === 'rental'
                ? [
                    'delivery_available' => (bool) ($validated['delivery_available'] ?? false),
                    'setup_included' => (bool) ($validated['setup_included'] ?? false),
                ]
                : null;

            $user->vendor()->create([
                'business_name' => trim($validated['business_name']),
                'slug' => $slug,
                'vendor_type' => $validated['vendor_type'],
                'category' => $validated['category'],
                'location' => $validated['location'],
                'island_wide' => $validated['location'] === 'islandwide',
                'description' => trim($validated['description']),
                'starting_price' => (float) $validated['price_min'],
                'price_note' => $validated['vendor_type'] === 'rental' ? 'Starting rental rate' : 'Starting package rate',
                'highlights' => array_values($validated['specialties'] ?? []),
                'specialties' => array_values($validated['specialties'] ?? []),
                'service_specs' => $validated['vendor_type'] === 'service' ? ($validated['service_specs'] ?? null) : null,
                'delivery_setup' => $deliverySetup,
                'business_registration_no' => trim($validated['br_number']),
                'verification_doc_path' => $verificationDocPath,
                'contact_phone' => trim($validated['phone']),
                'contact_email' => $validated['email'],
                'starter_samples' => $samplePaths,
                'cover_image_path' => $samplePaths[0] ?? null,
                'verification_status' => 'pending',
                'terms_accepted_at' => now(),
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('vendor.dashboard');
    }

    private function uniqueSlug(string $businessName): string
    {
        $base = Str::slug($businessName) ?: 'vendor';
        $slug = $base;
        $counter = 2;

        while (Vendor::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
