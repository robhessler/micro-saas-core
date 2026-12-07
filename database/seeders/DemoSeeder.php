<?php

namespace Database\Seeders;

use App\Billing\Billing;
use App\Billing\SubscriptionStatus;
use App\Enums\Role;
use App\Models\FeatureFlag;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Sample data for demo mode: a company with each demo persona, a paying
 * subscription with invoice history, and a few other organizations so the
 * admin area has something to show. Replace or extend this per demo app.
 */
class DemoSeeder extends Seeder
{
    public function run(Billing $billing): void
    {
        config(['mail.default' => 'array']);
        $password = Hash::make(config('demo.password'));

        $personas = collect(config('demo.personas'))->map(fn (array $persona) => User::factory()->create([
            'name' => $persona['name'],
            'email' => $persona['email'],
            'password' => $password,
            'is_admin' => $persona['admin'] ?? false,
            'created_at' => now()->subMonths(4),
        ]));

        $ownerKey = collect(config('demo.personas'))->search(fn ($p) => $p['role'] === 'owner') ?: $personas->keys()->first();

        $acme = Organization::create([
            'name' => 'Acme Inc',
            'owner_id' => $personas[$ownerKey]->id,
            'billing_name' => 'Acme Incorporated',
            'billing_email' => 'accounts@acme.test',
            'billing_address' => "100 Demo Street\nSpringfield",
            'created_at' => now()->subMonths(4),
        ]);

        foreach (config('demo.personas') as $key => $persona) {
            $acme->addMember($personas[$key], Role::from($persona['role']));
            $personas[$key]->switchOrganization($acme);
        }

        User::factory(6)->create(['password' => $password])
            ->each(fn (User $user) => $acme->addMember($user, Role::Member));

        $acme->invitations()->create(['email' => 'new.hire@acme.test', 'role' => Role::Member, 'invited_by' => $personas[$ownerKey]->id]);

        if ($billing->enabled()) {
            $this->subscriptionWithHistory($billing, $acme, 'pro', 'month', 3, paidThrough: 3);

            $globex = $this->otherOrganization('Globex Corporation', 12);
            $this->subscriptionWithHistory($billing, $globex, 'business', 'month', 2, paidThrough: 1);

            $initech = $this->otherOrganization('Initech', 4);
            $this->subscriptionWithHistory($billing, $initech, 'pro', 'year', 1, paidThrough: 1);
        }

        foreach (['Hooli', 'Vandelay Industries', 'Stark Labs', 'Wayne Enterprises'] as $name) {
            $this->otherOrganization($name, random_int(1, 3));
        }

        FeatureFlag::create(['key' => 'new-dashboard', 'description' => 'Redesigned dashboard (beta)', 'enabled' => false])
            ->organizations()->attach($acme);

        Audit::log('demo.reset', null, ['at' => now()->toIso8601String()]);
    }

    private function otherOrganization(string $name, int $members): Organization
    {
        $owner = User::factory()->create(['created_at' => now()->subMonths(random_int(1, 6))]);
        $organization = Organization::create(['name' => $name, 'owner_id' => $owner->id, 'created_at' => $owner->created_at]);
        $organization->addMember($owner, Role::Owner);
        $owner->switchOrganization($organization);

        User::factory(max(0, $members - 1))->create()
            ->each(fn (User $user) => $organization->addMember($user, Role::Member));

        return $organization;
    }

    /**
     * A subscription that started $periods periods ago, with one invoice per
     * period. The first $paidThrough invoices are paid; the rest are open.
     */
    private function subscriptionWithHistory(Billing $billing, Organization $organization, string $plan, string $interval, int $periods, int $paidThrough): void
    {
        $start = $interval === 'year' ? now()->subYears($periods - 1)->subMonth() : now()->subMonths($periods)->addDays(5);

        $subscription = Subscription::create([
            'organization_id' => $organization->id,
            'plan' => $plan,
            'interval' => $interval,
            'status' => SubscriptionStatus::Active,
            'gateway' => 'manual',
            'current_period_start' => $start,
            'current_period_end' => $billing->periodEnd($start, $interval),
            'created_at' => $start,
        ]);

        for ($i = 0; $i < $periods; $i++) {
            $periodStart = $subscription->current_period_start->copy();
            $invoice = $billing->invoiceSubscription($subscription, 'manual', 14);
            $issued = Carbon::parse($periodStart);

            $invoice->forceFill(['created_at' => $issued, 'due_at' => $issued->copy()->addDays(14)])->save();

            if ($i < $paidThrough) {
                $billing->markPaid($invoice, 'DEMO-'.strtoupper(substr(md5($invoice->number), 0, 8)));
                Invoice::whereKey($invoice->id)->update(['paid_at' => $issued->copy()->addDays(random_int(2, 10))]);
            }

            if ($i < $periods - 1) {
                $next = $subscription->current_period_end->copy();
                $subscription->update(['current_period_start' => $next, 'current_period_end' => $billing->periodEnd($next, $interval)]);
            }
        }

        if ($organization->invoices()->open()->where('due_at', '<', now())->exists()) {
            $subscription->update(['status' => SubscriptionStatus::PastDue]);
        }
    }
}
