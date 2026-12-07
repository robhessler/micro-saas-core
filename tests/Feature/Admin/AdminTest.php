<?php

namespace Tests\Feature\Admin;

use App\Billing\Billing;
use App\Billing\InvoiceStatus;
use App\Models\FeatureFlag;
use App\Models\Organization;
use App\Models\User;
use App\Support\Feature;
use App\Support\Health;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->withOrganization()->create(['is_admin' => true]);
    }

    public function test_non_admins_cannot_open_admin(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs(User::factory()->withOrganization()->create())->get('/admin')->assertForbidden();
    }

    public function test_admin_pages_render(): void
    {
        $organization = Organization::factory()->create();

        foreach (['/admin', '/admin/users', '/admin/users/'.$organization->owner_id, '/admin/organizations',
            '/admin/organizations/'.$organization->id, '/admin/invoices', '/admin/features', '/admin/jobs',
            '/admin/audit', '/admin/logs', '/admin/health'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_make_admin_command(): void
    {
        $user = User::factory()->create();

        $this->artisan('app:make-admin', ['email' => $user->email])->assertSuccessful();
        $this->assertTrue($user->fresh()->isAdmin());

        $this->artisan('app:make-admin', ['email' => $user->email, '--revoke' => true])->assertSuccessful();
        $this->assertFalse($user->fresh()->isAdmin());
    }

    public function test_admin_can_impersonate_and_return(): void
    {
        $target = User::factory()->withOrganization()->create();

        $this->actingAs($this->admin)->post("/admin/users/{$target->id}/impersonate")->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($target);
        $this->get('/dashboard')->assertSee('signed in as '.$target->email, false);

        $this->post('/impersonation/stop')->assertRedirect('/admin/users');
        $this->assertAuthenticatedAs($this->admin);

        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.impersonation_started', 'user_id' => $this->admin->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.impersonation_stopped', 'user_id' => $this->admin->id]);
    }

    public function test_admins_cannot_be_impersonated(): void
    {
        $other = User::factory()->create(['is_admin' => true]);

        $this->actingAs($this->admin)->post("/admin/users/{$other->id}/impersonate")->assertForbidden();
    }

    public function test_stop_impersonating_without_session_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())->post('/impersonation/stop')->assertForbidden();
    }

    public function test_admin_can_mark_invoice_paid_and_void(): void
    {
        Notification::fake();
        config(['billing.trial_days' => 0]);
        $organization = Organization::factory()->create();
        $billing = app(Billing::class);
        $billing->gateway()->subscribe($organization, $billing->plan('pro'), 'month');
        $invoice = $organization->invoices()->sole();

        $this->actingAs($this->admin)->get('/admin/invoices')->assertSee($invoice->number);
        $this->actingAs($this->admin)->post("/admin/invoices/{$invoice->id}/paid", ['reference' => 'TX-1'])->assertRedirect();
        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);

        $this->actingAs($this->admin)->post("/admin/invoices/{$invoice->id}/void")->assertStatus(422);

        $second = $billing->issueInvoice($organization, [['description' => 'Setup', 'quantity' => 1, 'unit_amount' => 500]], 'manual', 14);
        $this->actingAs($this->admin)->post("/admin/invoices/{$second->id}/void")->assertRedirect();
        $this->assertSame(InvoiceStatus::Void, $second->fresh()->status);
    }

    public function test_feature_flags_globally_and_per_organization(): void
    {
        $organization = Organization::factory()->create();
        $other = Organization::factory()->create();

        $this->actingAs($this->admin)->post('/admin/features', ['key' => 'new-editor', 'description' => 'Beta'])->assertRedirect();
        $flag = FeatureFlag::where('key', 'new-editor')->sole();
        $this->assertFalse(Feature::active('new-editor', $organization));

        $this->actingAs($this->admin)->put("/admin/features/{$flag->id}", ['enabled' => 0, 'organizations' => $organization->slug])->assertRedirect();
        $this->assertTrue(Feature::active('new-editor', $organization));
        $this->assertFalse(Feature::active('new-editor', $other));

        $this->actingAs($this->admin)->put("/admin/features/{$flag->id}", ['enabled' => 1, 'organizations' => ''])->assertRedirect();
        $this->assertTrue(Feature::active('new-editor', $other));

        $this->assertFalse(Feature::active('unknown-flag', $organization));
    }

    public function test_health_endpoint(): void
    {
        Cache::forever(Health::HEARTBEAT_KEY, now()->toIso8601String());
        config(['app.health_token' => 'secret-token']);

        $this->getJson('/health')->assertOk()->assertExactJson(['status' => 'ok']);
        $this->getJson('/health?token=secret-token')->assertOk()->assertJsonPath('checks.database.ok', true);

        Cache::forget(Health::HEARTBEAT_KEY);
        $this->getJson('/health')->assertStatus(503)->assertJsonPath('status', 'failing');
    }
}
