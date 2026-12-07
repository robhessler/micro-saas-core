<?php

namespace Tests\Feature\Billing;

use App\Billing\Billing;
use App\Billing\InvoiceStatus;
use App\Billing\SubscriptionStatus;
use App\Enums\Role;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\InvoiceIssued;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private Organization $organization;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config(['billing.trial_days' => 0, 'billing.tax_rate' => 0]);
        $this->organization = Organization::factory()->create();
        $this->owner = $this->organization->owner;
    }

    public function test_billing_page_shows_free_plan_by_default(): void
    {
        $this->actingAs($this->owner->fresh())->get('/billing')->assertOk()->assertSee('Free')->assertSee('Choose Pro');
        $this->assertFalse($this->organization->subscribed());
    }

    public function test_members_cannot_manage_billing(): void
    {
        $member = User::factory()->create();
        $this->organization->addMember($member, Role::Member);
        $member->switchOrganization($this->organization);

        $this->actingAs($member)->get('/billing')->assertForbidden();
        $this->actingAs($member)->post('/billing/subscribe', ['plan' => 'pro', 'interval' => 'month'])->assertForbidden();
    }

    public function test_subscribing_issues_and_emails_an_invoice(): void
    {
        $this->actingAs($this->owner->fresh())->post('/billing/subscribe', ['plan' => 'pro', 'interval' => 'month'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $organization = $this->organization->fresh();
        $this->assertTrue($organization->subscribed('pro'));
        $this->assertSame(10, $organization->planLimit('members'));

        $invoice = $organization->invoices()->sole();
        $this->assertSame(InvoiceStatus::Open, $invoice->status);
        $this->assertSame(1900, $invoice->total);
        $this->assertMatchesRegularExpression('/^INV-\d{4}-\d{6}$/', $invoice->number);
        Notification::assertSentOnDemand(InvoiceIssued::class);

        $this->actingAs($this->owner->fresh())->get("/billing/invoices/{$invoice->id}")->assertOk()->assertSee($invoice->number);
    }

    public function test_tax_is_added_to_invoices(): void
    {
        config(['billing.tax_rate' => 20]);

        $this->actingAs($this->owner->fresh())->post('/billing/subscribe', ['plan' => 'pro', 'interval' => 'year']);

        $invoice = $this->organization->invoices()->sole();
        $this->assertSame(19000, $invoice->subtotal);
        $this->assertSame(3800, $invoice->tax);
        $this->assertSame(22800, $invoice->total);
    }

    public function test_trial_starts_without_invoice_then_invoices_when_it_ends(): void
    {
        config(['billing.trial_days' => 14]);

        $this->actingAs($this->owner->fresh())->post('/billing/subscribe', ['plan' => 'pro', 'interval' => 'month']);
        $subscription = $this->organization->fresh()->subscription;

        $this->assertSame(SubscriptionStatus::Trialing, $subscription->status);
        $this->assertSame(0, $this->organization->invoices()->count());

        $this->travel(15)->days();
        app(Billing::class)->runRenewals();

        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
        $this->assertSame(1, $this->organization->invoices()->count());
    }

    public function test_overdue_invoice_moves_to_past_due_then_suspended_and_payment_restores(): void
    {
        config(['billing.gateways.manual.payment_terms_days' => 14, 'billing.grace_days' => 7]);
        $this->actingAs($this->owner->fresh())->post('/billing/subscribe', ['plan' => 'pro', 'interval' => 'year']);
        $subscription = $this->organization->fresh()->subscription;
        $invoice = $this->organization->invoices()->sole();

        $this->travel(15)->days();
        app(Billing::class)->runRenewals();
        $this->assertSame(SubscriptionStatus::PastDue, $subscription->fresh()->status);
        $this->assertTrue($this->organization->fresh()->subscribed());

        $this->travel(7)->days();
        app(Billing::class)->runRenewals();
        $this->assertSame(SubscriptionStatus::Suspended, $subscription->fresh()->status);
        $this->assertFalse($this->organization->fresh()->subscribed());

        $this->artisan('billing:mark-paid', ['number' => $invoice->number, '--reference' => 'BANK-123'])->assertSuccessful();
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
        $this->assertSame('BANK-123', $invoice->fresh()->payment_reference);
    }

    public function test_monthly_subscription_renews_with_new_invoice(): void
    {
        $this->actingAs($this->owner->fresh())->post('/billing/subscribe', ['plan' => 'pro', 'interval' => 'month']);
        app(Billing::class)->markPaid($this->organization->invoices()->sole());

        $this->travel(32)->days();
        $this->artisan('billing:renew')->assertSuccessful();

        $this->assertSame(2, $this->organization->invoices()->count());
        $this->assertTrue($this->organization->fresh()->subscription->current_period_end->isFuture());
    }

    public function test_cancel_ends_at_period_end_and_resume_undoes_it(): void
    {
        $this->actingAs($this->owner->fresh())->post('/billing/subscribe', ['plan' => 'pro', 'interval' => 'month']);
        $this->actingAs($this->owner->fresh())->post('/billing/cancel')->assertRedirect();
        $subscription = $this->organization->fresh()->subscription;
        $this->assertTrue($subscription->cancel_at_period_end);

        $this->actingAs($this->owner->fresh())->post('/billing/resume');
        $this->assertFalse($subscription->fresh()->cancel_at_period_end);

        $this->actingAs($this->owner->fresh())->post('/billing/cancel');
        $this->travel(32)->days();
        app(Billing::class)->runRenewals();

        $this->assertSame(SubscriptionStatus::Canceled, $subscription->fresh()->status);
        $this->assertFalse($this->organization->fresh()->subscribed());
        $this->assertSame('free', $this->organization->fresh()->plan()->key);
    }

    public function test_switching_plans_keeps_one_subscription(): void
    {
        $this->actingAs($this->owner->fresh())->post('/billing/subscribe', ['plan' => 'pro', 'interval' => 'month']);
        $this->actingAs($this->owner->fresh())->post('/billing/subscribe', ['plan' => 'business', 'interval' => 'year']);

        $this->assertSame(1, $this->organization->subscriptions()->count());
        $this->assertTrue($this->organization->fresh()->subscribed('business'));
    }

    public function test_free_plan_cannot_be_subscribed_to(): void
    {
        $this->actingAs($this->owner->fresh())->post('/billing/subscribe', ['plan' => 'free', 'interval' => 'month'])
            ->assertSessionHasErrors('plan');
    }

    public function test_member_limit_blocks_invites(): void
    {
        foreach (range(1, 2) as $i) {
            $this->organization->addMember(User::factory()->create(), Role::Member);
        }

        $this->actingAs($this->owner->fresh())->post('/organization/invitations', ['email' => 'x@example.com', 'role' => 'member'])
            ->assertSessionHasErrorsIn('invite', 'email');
    }

    public function test_billing_details_can_be_saved_and_appear_on_invoices(): void
    {
        $this->actingAs($this->owner->fresh())->put('/billing/details', [
            'billing_name' => 'Acme Ltd',
            'billing_email' => 'accounts@acme.test',
            'billing_address' => "1 Main St\nSpringfield",
            'tax_id' => 'GB123',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->owner->fresh())->post('/billing/subscribe', ['plan' => 'pro', 'interval' => 'month']);
        $invoice = $this->organization->invoices()->sole();

        $this->assertSame('Acme Ltd', $invoice->billing_details['name']);
        $this->assertSame('accounts@acme.test', $invoice->billing_details['email']);
    }

    public function test_subscribed_middleware_redirects_free_orgs(): void
    {
        Route::middleware(['web', 'auth', 'organization', 'subscribed'])->get('/_paid', fn () => 'ok');

        $this->actingAs($this->owner->fresh())->get('/_paid')->assertRedirect('/billing');

        $this->actingAs($this->owner->fresh())->post('/billing/subscribe', ['plan' => 'pro', 'interval' => 'month']);
        $this->actingAs($this->owner->fresh())->get('/_paid')->assertOk();
    }

    public function test_everything_is_unlocked_when_billing_is_off(): void
    {
        config(['billing.enabled' => false]);

        $this->assertTrue($this->organization->subscribed());
        $this->assertNull($this->organization->planLimit('members'));
    }
}
