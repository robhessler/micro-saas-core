<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_can_be_updated(): void
    {
        $user = User::factory()->withOrganization()->create();

        $this->actingAs($user)->get('/settings/profile')->assertOk();

        $this->actingAs($user)->put('/user/profile-information', [
            'name' => 'New Name',
            'email' => $user->email,
        ])->assertSessionHasNoErrors();

        $this->assertSame('New Name', $user->fresh()->name);
    }

    public function test_security_page_requires_password_confirmation(): void
    {
        $user = User::factory()->withOrganization()->create();

        $this->actingAs($user)->get('/settings/security')->assertRedirect('/user/confirm-password');

        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
            ->get('/settings/security')->assertOk()->assertSee('Two-factor authentication');
    }

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->withOrganization()->create();

        $this->actingAs($user)->put('/user/password', [
            'current_password' => 'password',
            'password' => 'another-strong-password-1',
            'password_confirmation' => 'another-strong-password-1',
        ])->assertSessionHasNoErrors();
    }

    public function test_two_factor_can_be_enabled(): void
    {
        $user = User::factory()->withOrganization()->create();

        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
            ->post('/user/two-factor-authentication')->assertSessionHasNoErrors();

        $this->assertNotNull($user->fresh()->two_factor_secret);

        $this->actingAs($user->fresh())->withSession(['auth.password_confirmed_at' => time()])
            ->get('/settings/security')->assertOk()->assertSee('Setup key');
    }
}
