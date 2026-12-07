<?php

namespace Tests\Feature\Organizations;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\OrganizationInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OrganizationTest extends TestCase
{
    use RefreshDatabase;

    private function memberOf(Organization $organization, Role $role): User
    {
        $user = User::factory()->create();
        $organization->addMember($user, $role);
        $user->switchOrganization($organization);

        return $user;
    }

    public function test_registration_creates_a_personal_organization(): void
    {
        $this->post('/register', [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'password' => 'a-strong-password-123',
            'password_confirmation' => 'a-strong-password-123',
        ]);

        $user = User::where('email', 'ada@example.com')->firstOrFail();
        $this->assertSame("Ada's workspace", $user->currentOrganization->name);
        $this->assertSame(Role::Owner, $user->roleIn($user->currentOrganization));
        $this->assertDatabaseHas('audit_logs', ['action' => 'organization.created', 'user_id' => $user->id]);
    }

    public function test_user_without_organization_is_sent_to_create_one(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect('/organizations/create');
    }

    public function test_user_can_create_and_switch_organizations(): void
    {
        $user = User::factory()->withOrganization()->create();
        $first = $user->currentOrganization;

        $this->actingAs($user)->post('/organizations', ['name' => 'Acme'])->assertRedirect('/organization');
        $this->assertSame('Acme', $user->fresh()->currentOrganization->name);

        $this->actingAs($user)->put("/organizations/{$first->id}/switch")->assertRedirect('/dashboard');
        $this->assertTrue($user->fresh()->currentOrganization->is($first));
    }

    public function test_cannot_switch_to_an_organization_you_do_not_belong_to(): void
    {
        $user = User::factory()->withOrganization()->create();
        $other = Organization::factory()->create();

        $this->actingAs($user)->put("/organizations/{$other->id}/switch")->assertForbidden();
    }

    public function test_admin_can_invite_and_invitee_can_accept(): void
    {
        Notification::fake();
        $organization = Organization::factory()->create();
        $admin = $this->memberOf($organization, Role::Admin);

        $this->actingAs($admin)->post('/organization/invitations', ['email' => 'New@Example.com', 'role' => 'member'])
            ->assertSessionHasNoErrors();

        $invitation = Invitation::where('email', 'new@example.com')->firstOrFail();
        Notification::assertSentOnDemand(OrganizationInvitation::class);

        $this->get("/invitations/{$invitation->token}")->assertOk()->assertSee($organization->name);

        $invitee = User::factory()->create(['email' => 'new@example.com']);
        $this->actingAs($invitee)->post("/invitations/{$invitation->token}/accept")->assertRedirect('/dashboard');

        $this->assertSame(Role::Member, $invitee->roleIn($organization));
        $this->assertTrue($invitee->fresh()->currentOrganization->is($organization));
        $this->assertDatabaseMissing('organization_invitations', ['id' => $invitation->id]);
    }

    public function test_invitation_cannot_be_accepted_by_a_different_email(): void
    {
        $organization = Organization::factory()->create();
        $invitation = $organization->invitations()->create(['email' => 'a@example.com', 'role' => 'member']);

        $this->actingAs(User::factory()->withOrganization()->create(['email' => 'b@example.com']))
            ->post("/invitations/{$invitation->token}/accept")
            ->assertSessionHasErrors('invitation');

        $this->assertSame(1, $organization->members()->count());
    }

    public function test_expired_invitation_is_rejected(): void
    {
        $organization = Organization::factory()->create();
        $invitation = $organization->invitations()->create(['email' => 'a@example.com', 'role' => 'member', 'expires_at' => now()->subDay()]);

        $this->actingAs(User::factory()->withOrganization()->create(['email' => 'a@example.com']))
            ->post("/invitations/{$invitation->token}/accept")
            ->assertSessionHasErrors('invitation');
    }

    public function test_members_cannot_invite_or_manage_members(): void
    {
        $organization = Organization::factory()->create();
        $member = $this->memberOf($organization, Role::Member);
        $other = $this->memberOf($organization, Role::Member);
        $member->switchOrganization($organization);

        $this->actingAs($member)->post('/organization/invitations', ['email' => 'x@example.com', 'role' => 'member'])->assertForbidden();
        $this->actingAs($member)->put("/organization/members/{$other->id}", ['role' => 'admin'])->assertForbidden();
        $this->actingAs($member)->delete("/organization/members/{$other->id}")->assertForbidden();
        $this->actingAs($member)->get('/organization/audit')->assertForbidden();
        $this->actingAs($member)->get('/organization')->assertOk();
    }

    public function test_admin_can_change_roles_and_remove_members_but_not_the_owner(): void
    {
        $organization = Organization::factory()->create();
        $admin = $this->memberOf($organization, Role::Admin);
        $member = $this->memberOf($organization, Role::Member);
        $admin->switchOrganization($organization);

        $this->actingAs($admin)->put("/organization/members/{$member->id}", ['role' => 'admin'])->assertRedirect();
        $this->assertSame(Role::Admin, $member->roleIn($organization));

        $this->actingAs($admin)->put("/organization/members/{$member->id}", ['role' => 'owner'])->assertSessionHasErrors('role');

        $this->actingAs($admin)->delete("/organization/members/{$organization->owner_id}")->assertStatus(422);

        $this->actingAs($admin)->delete("/organization/members/{$member->id}")->assertRedirect();
        $this->assertFalse($member->belongsToOrganization($organization));
        $this->assertDatabaseHas('audit_logs', ['action' => 'member.removed', 'organization_id' => $organization->id]);
    }

    public function test_member_can_leave(): void
    {
        $organization = Organization::factory()->create();
        $member = $this->memberOf($organization, Role::Member);

        $this->actingAs($member)->delete("/organization/members/{$member->id}")->assertRedirect('/dashboard');
        $this->assertFalse($member->belongsToOrganization($organization));
    }

    public function test_owner_can_view_audit_log(): void
    {
        $organization = Organization::factory()->create();

        $this->actingAs($organization->owner)->put('/organization', ['name' => 'Renamed'])->assertRedirect();
        $this->actingAs($organization->owner)->get('/organization/audit')->assertOk()->assertSee('organization.updated');
    }

    public function test_logins_are_audited(): void
    {
        $user = User::factory()->withOrganization()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertTrue(AuditLog::where('action', 'auth.login')->where('user_id', $user->id)->exists());
    }
}
