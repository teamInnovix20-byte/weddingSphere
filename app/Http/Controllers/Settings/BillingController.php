<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateBillingProfileRequest;
use App\Models\AccountActivity;
use App\Models\BillingPlan;
use App\Models\Invoice;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AccountActivityLogger;
use App\Services\AccountSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BillingController extends Controller
{
    public const DEFAULT_VAT_RATE = 18.00;

    public function __construct(
        private readonly AccountSettingsService $settings,
        private readonly AccountActivityLogger $activity,
    ) {}

    /**
     * Save local billing and VAT details (vat_verified_at is only set manually by admin).
     */
    public function update(UpdateBillingProfileRequest $request): RedirectResponse
    {
        $user = $this->user($request);
        $profile = $this->settings->billingProfile($user);
        $validated = $request->validated();

        $newVat = $this->nullableString($validated['vat_number'] ?? null);
        $vatChanged = $newVat !== $profile->vat_number;

        $profile->fill([
            'billing_name' => $this->nullableString($validated['billing_name'] ?? null),
            'vat_number' => $newVat,
            'address' => $this->nullableString($validated['address'] ?? null),
            'city' => $this->nullableString($validated['city'] ?? null),
            'invoice_email' => $this->nullableString($validated['invoice_email'] ?? null),
            'invoice_notes' => $this->nullableString($validated['invoice_notes'] ?? null),
        ]);

        // Changing the VAT number invalidates any prior manual verification until re-checked.
        if ($vatChanged) {
            $profile->vat_verified_at = null;
        }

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
     * Select/switch a local billing plan and issue a real "due" invoice inside a transaction.
     */
    public function changePlan(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:billing_plans,id'],
        ]);

        $plan = BillingPlan::query()
            ->where('is_active', true)
            ->findOrFail((int) $validated['plan_id']);

        $invoice = DB::transaction(function () use ($user, $plan): Invoice {
            $now = now();
            $periodEnd = match ($plan->interval) {
                'monthly' => $now->copy()->addMonth(),
                'yearly' => $now->copy()->addYear(),
                default => $now->copy()->addYear(),
            };

            $subscription = Subscription::query()->updateOrCreate(
                ['user_id' => $user->getKey()],
                [
                    'plan_id' => $plan->getKey(),
                    'status' => Subscription::STATUS_PENDING,
                    'current_period_start' => $now,
                    'current_period_end' => $periodEnd,
                    'cancel_at_period_end' => false,
                ],
            );

            // Compute money using integer minor units (cents) to avoid floating-point drift.
            $subtotalCents = (int) round(((float) $plan->amount) * 100);
            $vatRateBasisPoints = (int) round(self::DEFAULT_VAT_RATE * 100);
            $vatCents = intdiv(($subtotalCents * $vatRateBasisPoints) + 5000, 10000);
            $totalCents = $subtotalCents + $vatCents;

            $number = $this->nextInvoiceNumber();

            $invoice = Invoice::query()->create([
                'user_id' => $user->getKey(),
                'subscription_id' => $subscription->getKey(),
                'number' => $number,
                'description' => $plan->name.' ('.$plan->interval.')',
                'subtotal' => number_format($subtotalCents / 100, 2, '.', ''),
                'vat_rate' => number_format(self::DEFAULT_VAT_RATE, 2, '.', ''),
                'vat_amount' => number_format($vatCents / 100, 2, '.', ''),
                'total' => number_format($totalCents / 100, 2, '.', ''),
                'currency' => $plan->currency,
                'status' => Invoice::STATUS_DUE,
                'issued_at' => $now,
                'due_at' => $now->copy()->addDays(14),
                'source' => 'plan_change',
                'meta' => [
                    'plan_slug' => $plan->slug,
                    'plan_name' => $plan->name,
                    'interval' => $plan->interval,
                ],
            ]);

            $invoice->items()->create([
                'description' => $plan->name.' ('.$plan->interval.')',
                'quantity' => 1,
                'unit_price' => number_format($subtotalCents / 100, 2, '.', ''),
                'vat_rate' => number_format(self::DEFAULT_VAT_RATE, 2, '.', ''),
                'line_total' => number_format($totalCents / 100, 2, '.', ''),
            ]);

            return $invoice;
        });

        $this->activity->log(
            $user,
            AccountActivity::EVENT_BILLING_UPDATED,
            ['action' => 'plan_selected', 'invoice_number' => $invoice->number],
            request: $request,
        );

        return redirect()
            ->route('settings.show', 'billing')
            ->with('status', 'Invoice '.$invoice->number.' created as due. Payment gateway is not connected yet.');
    }

    /**
     * Stream the signed-in user's real invoice statement as CSV.
     */
    public function statement(Request $request): StreamedResponse
    {
        $user = $this->user($request);
        $invoices = $user->invoices()
            ->latest('issued_at')
            ->latest('id')
            ->get();

        $filename = 'weddingsphere-statement-'.$user->id.'.csv';

        return response()->streamDownload(function () use ($invoices): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fputcsv($out, ['Invoice Number', 'Issued Date', 'Due Date', 'Description', 'Subtotal', 'VAT Rate (%)', 'VAT Amount', 'Total', 'Currency', 'Status']);

            foreach ($invoices as $invoice) {
                fputcsv($out, [
                    $invoice->number,
                    $invoice->issued_at?->timezone('Asia/Colombo')->format('Y-m-d') ?? '',
                    $invoice->due_at?->timezone('Asia/Colombo')->format('Y-m-d') ?? '',
                    $invoice->description,
                    (string) $invoice->subtotal,
                    (string) $invoice->vat_rate,
                    (string) $invoice->vat_amount,
                    (string) $invoice->total,
                    $invoice->currency,
                    $invoice->status,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Download a printable HTML invoice owned by the signed-in user.
     */
    public function downloadInvoice(Request $request, Invoice $invoice): Response
    {
        Gate::authorize('download', $invoice);

        $user = $this->user($request);
        $invoice->loadMissing('items');
        $profile = $this->settings->billingProfile($user);

        $html = view('settings.invoice-download', [
            'invoice' => $invoice,
            'profile' => $profile,
            'user' => $user,
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$invoice->number.'.html"',
        ]);
    }

    /**
     * Download the saved local billing & VAT summary as JSON.
     */
    public function downloadSummary(Request $request): StreamedResponse
    {
        $user = $this->user($request);
        $profile = $this->settings->billingProfile($user);
        $invoices = $user->invoices()
            ->latest('issued_at')
            ->latest('id')
            ->get()
            ->map(fn (Invoice $invoice): array => [
                'number' => $invoice->number,
                'description' => $invoice->description,
                'subtotal' => (string) $invoice->subtotal,
                'vat_rate' => (string) $invoice->vat_rate,
                'vat_amount' => (string) $invoice->vat_amount,
                'total' => (string) $invoice->total,
                'currency' => $invoice->currency,
                'status' => $invoice->status,
                'issued_at' => $invoice->issued_at?->toIso8601String(),
                'due_at' => $invoice->due_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'account_id' => $user->id,
            'payment_gateway_connected' => false,
            'vat_verification_status' => $profile->hasVerifiedVat()
                ? 'verified'
                : ($profile->hasVatNumber() ? 'unverified' : 'not_provided'),
            'billing_profile' => [
                'billing_name' => $profile->billing_name,
                'vat_number' => $profile->vat_number,
                'vat_verified_at' => $profile->vat_verified_at?->toIso8601String(),
                'address' => $profile->address,
                'city' => $profile->city,
                'invoice_email' => $profile->invoice_email,
                'invoice_notes' => $profile->invoice_notes,
                'currency' => $profile->currency ?: 'LKR',
                'updated_at' => $profile->updated_at?->toIso8601String(),
            ],
            'invoices' => $invoices,
        ];

        $filename = 'weddingsphere-billing-summary-'.$user->id.'.json';

        return response()->streamDownload(function () use ($payload): void {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    private function nextInvoiceNumber(): string
    {
        $year = now()->format('Y');
        $prefix = 'INV-'.$year.'-';

        $latest = Invoice::query()
            ->where('number', 'like', $prefix.'%')
            ->orderByDesc('number')
            ->value('number');

        $seq = 1;

        if (is_string($latest) && preg_match('/^INV-\d{4}-(\d+)$/', $latest, $matches) === 1) {
            $seq = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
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
