<?php

namespace Tests\Feature\Demo;

use App\Billing\SubscriptionStatus;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['demo.enabled' => true]);
    }

    public function test_demo_seeder_builds_sample_data(): void
    {
        $this->seed(DemoSeeder::class);

        $acme = Organization::where('name', 'Acme Inc')->sole();
        $this->assertSame('owner@demo.test', $acme->owner->email);
        $this->assertGreaterThanOrEqual(10, $acme->members()->count());
        $this->assertTrue($acme->subscribed('pro'));
        $this->assertSame(3, $acme->invoices()->where('status', 'paid')->count());

        $globex = Organization::where('name', 'Globex Corporation')->sole();
        $this->assertSame(SubscriptionStatus::PastDue, $globex->subscription->status);

        $this->assertTrue(User::where('email', 'staff@demo.test')->sole()->isAdmin());
    }

    public function test_login_page_shows_personas_and_one_click_login_works(): void
    {
        $this->seed(DemoSeeder::class);

        $this->get('/login')->assertOk()->assertSee('Try the demo as')->assertSee('Olivia Owner');

        $this->post('/demo/login/owner')->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs(User::where('email', 'owner@demo.test')->sole());

        $this->get('/dashboard')->assertOk()->assertSee('live demo');
    }

    public function test_staff_persona_lands_in_admin(): void
    {
        $this->seed(DemoSeeder::class);

        $this->post('/demo/login/staff')->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
    }

    public function test_unknown_persona_404s_and_demo_login_is_off_outside_demo_mode(): void
    {
        $this->post('/demo/login/nobody')->assertNotFound();

        config(['demo.enabled' => false]);
        $this->post('/demo/login/owner')->assertNotFound();
    }

    public function test_account_changes_are_blocked_in_demo(): void
    {
        $this->seed(DemoSeeder::class);
        $owner = User::where('email', 'owner@demo.test')->sole();

        $this->actingAs($owner)->put('/user/password', [
            'current_password' => config('demo.password'),
            'password' => 'hijacked-password-1',
            'password_confirmation' => 'hijacked-password-1',
        ])->assertSessionHas('status', 'That action is disabled in the demo.');

        $this->actingAs($owner)->put('/user/profile-information', ['name' => 'X', 'email' => 'x@evil.test']);
        $this->assertSame('owner@demo.test', $owner->fresh()->email);
    }

    public function test_reset_refuses_outside_demo_mode(): void
    {
        config(['demo.enabled' => false]);
        User::factory()->create();

        $this->artisan('demo:reset')->assertFailed();
        $this->assertSame(1, User::count());
    }

    public function test_default_seeder_creates_local_admin_when_not_in_demo(): void
    {
        config(['demo.enabled' => false]);
        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'test@example.com')->sole();
        $this->assertTrue($user->isAdmin());
        $this->assertSame('Test Organization', $user->currentOrganization->name);
    }
}
