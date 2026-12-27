<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorCategory;
use App\Notifications\VendorApplicationSubmitted;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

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
            'classifications' => VendorCategory::activeByClassification(),
            'locations' => self::LOCATIONS,
        ]);
    }

    /**
     * Validate and create the vendor's User and Vendor records, then sign them in.
     */
    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $vendorType = $request->input('vendor_type', 'portfolio');
        $allowedCategories = is_string($vendorType)
            ? VendorCategory::activeSlugsForClassification($vendorType)
            : [];

        $validated = $request->validate([
            'vendor_type' => ['required', Rule::in(array_keys(Vendor::CLASSIFICATIONS))],
            'category' => ['required', Rule::in($allowedCategories)],
            'business_name' => ['required', 'string', 'max:180'],
            'name' => ['required', 'string', 'max:120'],
            'location' => ['required', Rule::in(array_keys(self::LOCATIONS))],
            'price_min' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'phone' => ['required', 'string', 'max:30'],
            'br_number' => ['required', 'string', 'max:64'],
            'verification_doc' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:5120'],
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

        $storedFiles = [
            'public' => [],
            'local' => [],
        ];
        $submittedApplication = null;

        try {
            $user = DB::transaction(function () use ($validated, $request, $auditLogger, &$storedFiles, &$submittedApplication): User {
                $samplePaths = [];
                if ($request->hasFile('starter_samples')) {
                    foreach ($request->file('starter_samples') as $sampleFile) {
                        $storedPath = $sampleFile->store('vendor-samples', 'public');
                        if (! is_string($storedPath) || $storedPath === '') {
                            throw new RuntimeException('Unable to store starter sample image.');
                        }

                        $samplePaths[] = $storedPath;
                        $storedFiles['public'][] = $storedPath;
                    }
                }

                $user = User::create([
                    'name' => trim($validated['name']),
                    'email' => $validated['email'],
                    'phone' => trim($validated['phone']),
                    'password' => Hash::make($validated['password']),
                    'role' => 'vendor',
                ]);

                $slug = $this->uniqueSlug($validated['business_name']);
                $specialties = array_values($validated['specialties'] ?? []);
                $deliverySetup = $validated['vendor_type'] === 'rental'
                    ? [
                        'delivery_available' => (bool) ($validated['delivery_available'] ?? false),
                        'setup_included' => (bool) ($validated['setup_included'] ?? false),
                    ]
                    : null;
                $serviceSpecs = $validated['vendor_type'] === 'service' ? ($validated['service_specs'] ?? null) : null;
                $priceNote = $validated['vendor_type'] === 'rental' ? 'Starting rental rate' : 'Starting package rate';

                $vendor = $user->vendor()->create([
                    'business_name' => trim($validated['business_name']),
                    'slug' => $slug,
                    'vendor_type' => $validated['vendor_type'],
                    'category' => $validated['category'],
                    'location' => $validated['location'],
                    'island_wide' => $validated['location'] === 'islandwide',
                    'description' => trim($validated['description']),
                    'starting_price' => (float) $validated['price_min'],
                    'price_note' => $priceNote,
                    'highlights' => $specialties,
                    'specialties' => $specialties,
                    'service_specs' => $serviceSpecs,
                    'delivery_setup' => $deliverySetup,
                    'business_registration_no' => trim($validated['br_number']),
                    'contact_phone' => trim($validated['phone']),
                    'contact_email' => $validated['email'],
                    'starter_samples' => $samplePaths,
                    'cover_image_path' => $samplePaths[0] ?? null,
                    'verification_status' => 'pending',
                    'terms_accepted_at' => now(),
                ]);

                $application = $vendor->application()->create([
                    'user_id' => $user->getKey(),
                    'record_origin' => 'live',
                    'status' => 'pending',
                    'business_name' => $vendor->business_name,
                    'owner_name' => trim($validated['name']),
                    'headline' => null,
                    'vendor_type' => $vendor->vendor_type,
                    'category' => $vendor->category,
                    'category_label' => VendorCategory::labelFor($vendor->category),
                    'location' => $vendor->location,
                    'location_label' => self::LOCATIONS[$vendor->location]
                        ?? ucfirst(str_replace('-', ' ', (string) $vendor->location)),
                    'contact_email' => $vendor->contact_email,
                    'contact_phone' => $vendor->contact_phone,
                    'description' => $vendor->description,
                    'starting_price' => $vendor->starting_price,
                    'price_note' => $vendor->price_note,
                    'highlights' => $vendor->highlights,
                    'specialties' => $vendor->specialties,
                    'service_specs' => $vendor->service_specs,
                    'delivery_setup' => $vendor->delivery_setup,
                ]);

                $document = null;
                if ($request->hasFile('verification_doc')) {
                    $documentFile = $request->file('verification_doc');
                    $mime = $documentFile->getMimeType();
                    $extension = $this->verificationDocumentExtension($mime);

                    if ($extension === null) {
                        throw new RuntimeException('Unsupported verification document type.');
                    }

                    $documentPath = $documentFile->storeAs(
                        'vendor-docs/applications/'.$application->getKey(),
                        Str::uuid()->toString().'.'.$extension,
                        'local'
                    );

                    if (! is_string($documentPath) || $documentPath === '') {
                        throw new RuntimeException('Unable to store verification document.');
                    }

                    $storedFiles['local'][] = $documentPath;

                    $document = $application->documents()->create([
                        'document_type' => 'verification_document',
                        'version' => 1,
                        'disk' => 'local',
                        'path' => $documentPath,
                        'original_name' => Str::limit(basename($documentFile->getClientOriginalName()), 255, ''),
                        'mime' => $mime,
                        'size' => $documentFile->getSize() ?: 0,
                        'uploaded_by' => $user->getKey(),
                        'review_status' => 'submitted',
                    ]);

                    $vendor->update(['verification_doc_path' => $documentPath]);
                }

                $application->events()->create([
                    'type' => 'submitted',
                    'from_status' => null,
                    'to_status' => 'pending',
                    'actor_id' => $user->getKey(),
                    'actor_name' => $user->name,
                    'actor_role' => 'vendor',
                    'note' => 'Submitted through vendor registration.',
                    'metadata' => [
                        'record_origin' => 'live',
                        'vendor_id' => $vendor->getKey(),
                    ],
                ]);

                $auditLogger->record([
                    'domain' => 'ven',
                    'severity' => 'info',
                    'action' => 'vendor.application.submitted',
                    'title' => 'Vendor Application Submitted',
                    'summary' => sprintf('New vendor application submitted for %s.', $vendor->business_name),
                    'description' => 'A vendor completed registration and submitted an application for administrative review. The vendor remains pending and is not publicly visible.',
                    'subject_type' => 'vendor_application',
                    'subject_id' => (string) $application->getKey(),
                    'subject_label' => $application->business_name,
                    'context' => $application->category_label,
                    'metadata' => [
                        'application_id' => $application->getKey(),
                        'vendor_id' => $vendor->getKey(),
                        'user_id' => $user->getKey(),
                        'record_origin' => 'live',
                        'status' => 'pending',
                        'vendor_type' => $vendor->vendor_type,
                        'category' => $vendor->category,
                        'verification_document_id' => $document?->getKey(),
                        'verification_document_attached' => $document !== null,
                    ],
                ], $user);

                $submittedApplication = $application;

                return $user;
            });
        } catch (Throwable $exception) {
            $this->deleteStoredFiles($storedFiles);

            throw $exception;
        }

        if ($submittedApplication instanceof VendorApplication) {
            $notification = VendorApplicationSubmitted::fromApplication($submittedApplication);

            User::query()
                ->where('role', 'admin')
                ->get()
                ->each(fn (User $admin) => $admin->notify($notification));
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('vendor.dashboard');
    }

    private function verificationDocumentExtension(?string $mime): ?string
    {
        return match ($mime) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => null,
        };
    }

    /**
     * Remove files written during a registration transaction that did not complete.
     *
     * @param  array{public: list<string>, local: list<string>}  $storedFiles
     */
    private function deleteStoredFiles(array $storedFiles): void
    {
        if ($storedFiles['public'] !== []) {
            Storage::disk('public')->delete($storedFiles['public']);
        }

        if ($storedFiles['local'] !== []) {
            Storage::disk('local')->delete($storedFiles['local']);
        }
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
