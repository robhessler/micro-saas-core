<?php

namespace App\Billing\Gateways;

use App\Billing\Billing;
use App\Billing\Contracts\PaymentGateway;
use App\Billing\Plan;
use App\Billing\SubscriptionStatus;
use App\Models\Organization;
use App\Models\Subscription;
use App\Support\Audit;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Invoice-based billing with no outside service. Each period an invoice is
 * issued and emailed; the customer pays by bank transfer (or any offline
 * method) and an admin marks it paid. Unpaid invoices move the subscription
 * to past due, then suspended after the grace period.
 */
class ManualGateway implements PaymentGateway
{
    public function __construct(private Billing $billing) {}

    public function name(): string
    {
        return 'manual';
    }

    public function subscribe(Organization $organization, Plan $plan, string $interval): ?Response
    {
        $trialDays = (int) config('billing.trial_days', 0);
        $hadSubscription = $organization->subscriptions()->exists();
        $start = now();

        if ($trialDays > 0 && ! $hadSubscription) {
            $subscription = $organization->subscriptions()->create([
                'plan' => $plan->key,
                'interval' => $interval,
                'status' => SubscriptionStatus::Trialing,
                'gateway' => $this->name(),
                'trial_ends_at' => $start->copy()->addDays($trialDays),
                'current_period_start' => $start,
                'current_period_end' => $start->copy()->addDays($trialDays),
            ]);
        } else {
            $subscription = $organization->subscriptions()->create([
                'plan' => $plan->key,
                'interval' => $interval,
                'status' => SubscriptionStatus::Active,
                'gateway' => $this->name(),
                'current_period_start' => $start,
                'current_period_end' => $this->billing->periodEnd($start, $interval),
            ]);

            $this->billing->invoiceSubscription($subscription, $this->name(), $this->termsDays());
        }

        Audit::log('billing.subscribed', $subscription, ['plan' => $plan->key, 'interval' => $interval, 'status' => $subscription->status->value], $organization);

        return null;
    }

    public function swap(Subscription $subscription, Plan $plan, string $interval): void
    {
        // Takes effect on the next invoice. No proration, which keeps invoices simple.
        $subscription->update(['plan' => $plan->key, 'interval' => $interval]);
    }

    public function cancel(Subscription $subscription): void
    {
        $subscription->update(['cancel_at_period_end' => true]);
    }

    public function resume(Subscription $subscription): void
    {
        $subscription->update(['cancel_at_period_end' => false]);
    }

    public function renew(Subscription $subscription): void
    {
        $start = $subscription->current_period_end->copy();

        $subscription->update([
            'status' => $subscription->status === SubscriptionStatus::Trialing ? SubscriptionStatus::Active : $subscription->status,
            'current_period_start' => $start,
            'current_period_end' => $this->billing->periodEnd($start, $subscription->interval),
        ]);

        $this->billing->invoiceSubscription($subscription->fresh(), $this->name(), $this->termsDays());
        Audit::log('billing.subscription_renewed', $subscription, ['plan' => $subscription->plan], $subscription->organization);
    }

    public function handleWebhook(Request $request): Response
    {
        return response()->noContent();
    }

    private function termsDays(): int
    {
        return (int) config('billing.gateways.manual.payment_terms_days', 14);
    }
}
