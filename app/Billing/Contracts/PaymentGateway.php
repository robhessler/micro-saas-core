<?php

namespace App\Billing\Contracts;

use App\Billing\Plan;
use App\Models\Organization;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A way of collecting money. The app owns plans, subscriptions and invoices;
 * a gateway only starts, changes and stops payment for them.
 *
 * To add a card processor, implement this interface, register the class in
 * config/billing.php under "gateways", and set BILLING_GATEWAY. Nothing else
 * in the app needs to change.
 */
interface PaymentGateway
{
    public function name(): string;

    /**
     * Start a subscription. Return a redirect (e.g. to a hosted checkout page)
     * if the customer must act; return null when the subscription is ready.
     */
    public function subscribe(Organization $organization, Plan $plan, string $interval): ?Response;

    /**
     * Move an existing subscription to another plan or interval.
     */
    public function swap(Subscription $subscription, Plan $plan, string $interval): void;

    /**
     * Stop renewing at the end of the current period.
     */
    public function cancel(Subscription $subscription): void;

    /**
     * Undo a pending cancellation.
     */
    public function resume(Subscription $subscription): void;

    /**
     * Called on the scheduled renewal run for subscriptions whose period ended.
     * Gateways that renew on their own side can do nothing here.
     */
    public function renew(Subscription $subscription): void;

    /**
     * Handle a callback from the processor at POST /billing/webhook/{gateway}.
     */
    public function handleWebhook(Request $request): Response;
}
