<?php

namespace Tests\Feature;

use App\Models\BillingPlan;
use App\Models\Invoice;
use App\Models\User;
use App\Models\UserBillingProfile;
use Database\Seeders\BillingPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_billing_ledger_routes(): void
    {
        $this->patch(route('settings.billing.update'), [])->assertRedirect(route('login'));
        $this->post(route('settings.billing.change-plan'), [])->assertRedirect(route('login'));
        $this->get(route('settings.billing.statement'))->assertRedirect(route('login'));
        $this->get(route('settings.billing.invoices.download', 1))->assertRedirect(route('login'));
    }

    public function test_billing_profile_validation_and_manual_vat_gating(): void
    {
        $user = User::factory()->create(['email' => 'vat@example.lk']);

        // Invalid email rejected
        $this->actingAs($user)
            ->patch(route('settings.billing.update'), [
                'invoice_email' => 'not-an-email',
            ])
            ->assertSessionHasErrors('invoice_email');

        // Saving a VAT number never marks it verified automatically
        $this->actingAs($user)
            ->patch(route('settings.billing.update'), [
                'billing_name' => 'Perera Weddings',
                'vat_number' => '134567890-7000',
                'address' => '10 Galle Road',
                'city' => 'Colombo',
                'invoice_email' => 'billing@example.lk',
            ])
            ->assertRedirect(route('settings.show', 'billing'))
            ->assertSessionHas('status', 'Billing details saved.');

        $profile = UserBillingProfile::query()->findOrFail($user->id);
        $this->assertNull($profile->vat_verified_at);
        $this->assertFalse($profile->hasVerifiedVat());

        $this->actingAs($user)
            ->get(route('settings.show', 'billing'))
            ->assertOk()
            ->assertSee('Pending verification')
            ->assertSee('VAT Pending')
            ->assertDontSee('VAT verified');

        // Manual admin verification shows "VAT verified"
        $profile->forceFill(['vat_verified_at' => now()])->save();

        $this->actingAs($user)
            ->get(route('settings.show', 'billing'))
            ->assertOk()
            ->assertSee('VAT verified');

        // Changing VAT number resets verification back to null (Pending)
        $this->actingAs($user)
            ->patch(route('settings.billing.update'), [
                'billing_name' => 'Perera Weddings',
                'vat_number' => '999999999-7000',
                'invoice_email' => 'billing@example.lk',
            ])
            ->assertRedirect(route('settings.show', 'billing'));

        $this->assertNull($profile->fresh()->vat_verified_at);
        $this->assertFalse($profile->fresh()->hasVerifiedVat());
    }

    public function test_selecting_a_plan_creates_due_invoice_with_vat_and_enforces_ownership(): void
    {
        $this->seed(BillingPlanSeeder::class);
        $plan = BillingPlan::query()->where('slug', 'premier-couple-suite')->firstOrFail();

        $owner = User::factory()->create(['role' => 'couple', 'email' => 'owner@example.lk']);
        $other = User::factory()->create(['role' => 'couple', 'email' => 'other@example.lk']);

        $this->actingAs($owner)
            ->post(route('settings.billing.change-plan'), ['plan_id' => $plan->id])
            ->assertRedirect(route('settings.show', 'billing'));

        $invoice = Invoice::query()->where('user_id', $owner->id)->sole();
        $this->assertSame(Invoice::STATUS_DUE, $invoice->status);
        $this->assertSame('45000.00', (string) $invoice->subtotal);
        $this->assertSame('18.00', (string) $invoice->vat_rate);
        $this->assertSame('8100.00', (string) $invoice->vat_amount);
        $this->assertSame('53100.00', (string) $invoice->total);
        $this->assertCount(1, $invoice->items);
        $this->assertMatchesRegularExpression('/^INV-\d{4}-00001$/', $invoice->number);

        // Owner sees invoice & disabled payment actions on billing page
        $this->actingAs($owner)
            ->get(route('settings.show', 'billing'))
            ->assertOk()
            ->assertSee($invoice->number)
            ->assertSee('53,100.00')
            ->assertSee('Due')
            ->assertSee('Add payment method')
            ->assertSee('Make a Payment')
            ->assertSee('disabled', false);

        // Owner can download their invoice HTML
        $download = $this->actingAs($owner)
            ->get(route('settings.billing.invoices.download', $invoice));
        $download->assertOk()
            ->assertSee($invoice->number)
            ->assertSee('53,100.00');

        // Another user is forbidden from downloading owner's invoice
        $this->actingAs($other)
            ->get(route('settings.billing.invoices.download', $invoice))
            ->assertForbidden();

        // Owner can download statement CSV containing only their invoice
        $csv = $this->actingAs($owner)->get(route('settings.billing.statement'));
        $csv->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $csv->headers->get('content-type'));
        $this->assertStringContainsString($invoice->number, $csv->streamedContent());

        $otherCsv = $this->actingAs($other)->get(route('settings.billing.statement'));
        $otherCsv->assertOk();
        $this->assertStringNotContainsString($invoice->number, $otherCsv->streamedContent());
    }
}
