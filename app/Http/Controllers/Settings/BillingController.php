<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateBillingProfileRequest;
use App\Models\AccountActivity;
use App\Models\User;
use App\Services\AccountActivityLogger;
use App\Services\AccountSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BillingController extends Controller
{
    public function __construct(
        private readonly AccountSettingsService $settings,
        private readonly AccountActivityLogger $activity,
    ) {}

    /**
     * Save local billing and VAT details (without external gateway verification).
     */
    public function update(UpdateBillingProfileRequest $request): RedirectResponse
    {
        $user = $this->user($request);
        $profile = $this->settings->billingProfile($user);
        $validated = $request->validated();

        $profile->fill([
            'billing_name' => $this->nullableString($validated['billing_name'] ?? null),
            'vat_number' => $this->nullableString($validated['vat_number'] ?? null),
            'address' => $this->nullableString($validated['address'] ?? null),
            'city' => $this->nullableString($validated['city'] ?? null),
            'invoice_email' => $this->nullableString($validated['invoice_email'] ?? null),
            'invoice_notes' => $this->nullableString($validated['invoice_notes'] ?? null),
        ]);
        $profile->save();

        $this->activity->log(
            $user,
            AccountActivity::EVENT_BILLING_UPDATED,
            request: $request,
        );

        return redirect()
            ->route('settings.show', 'billing')
            ->with('status', 'Billing details saved.');
    }

    /**
     * Download the saved local billing & VAT summary as JSON.
     */
    public function downloadSummary(Request $request): StreamedResponse
    {
        $user = $this->user($request);
        $profile = $this->settings->billingProfile($user);

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'account_id' => $user->id,
            'payment_gateway_connected' => false,
            'vat_verification_status' => $profile->hasVatNumber() ? 'unverified' : 'not_provided',
            'billing_profile' => [
                'billing_name' => $profile->billing_name,
                'vat_number' => $profile->vat_number,
                'address' => $profile->address,
                'city' => $profile->city,
                'invoice_email' => $profile->invoice_email,
                'invoice_notes' => $profile->invoice_notes,
                'updated_at' => $profile->updated_at?->toIso8601String(),
            ],
            'invoices' => [],
        ];

        $filename = 'weddingsphere-billing-summary-'.$user->id.'.json';

        return response()->streamDownload(function () use ($payload): void {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
