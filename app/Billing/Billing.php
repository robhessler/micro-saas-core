<?php

namespace App\Billing;

use App\Billing\Contracts\PaymentGateway;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Subscription;
use App\Notifications\InvoiceIssued;
use App\Support\Audit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use InvalidArgumentException;

class Billing
{
    public const INTERVALS = ['month', 'year'];

    public function enabled(): bool
    {
        return (bool) config('billing.enabled');
    }

    /**
     * @return Collection<string, Plan>
     */
    public function plans(): Collection
    {
        return collect(config('billing.plans', []))
            ->map(fn (array $plan, string $key) => Plan::fromConfig($key, $plan));
    }

    public function plan(string $key): Plan
    {
        return $this->plans()->get($key)
            ?? throw new InvalidArgumentException("Unknown billing plan [{$key}].");
    }

    public function defaultPlan(): Plan
    {
        return $this->plan(config('billing.default_plan', 'free'));
    }

    public function gateway(?string $name = null): PaymentGateway
    {
        $name ??= config('billing.gateway', 'manual');
        $class = config("billing.gateways.{$name}.class")
            ?? throw new InvalidArgumentException("Unknown billing gateway [{$name}].");

        return app($class);
    }

    public function periodEnd(Carbon $start, string $interval): Carbon
    {
        return $interval === 'year' ? $start->copy()->addYearNoOverflow() : $start->copy()->addMonthNoOverflow();
    }

    /**
     * Issue an invoice for one billing period of a subscription.
     */
    public function invoiceSubscription(Subscription $subscription, string $gateway, int $termsDays): Invoice
    {
        $plan = $subscription->planDetails();
        $interval = $subscription->interval;
        $amount = $plan->price($interval);

        return $this->issueInvoice(
            $subscription->organization,
            [[
                'description' => "{$plan->name} plan, billed ".($interval === 'year' ? 'yearly' : 'monthly')
                    .' ('.$subscription->current_period_start->toFormattedDateString()
                    .' – '.$subscription->current_period_end->toFormattedDateString().')',
                'quantity' => 1,
                'unit_amount' => $amount,
            ]],
            $gateway,
            $termsDays,
            $subscription,
        );
    }

    /**
     * @param  list<array{description: string, quantity: int, unit_amount: int}>  $items
     */
    public function issueInvoice(
        Organization $organization,
        array $items,
        string $gateway,
        int $termsDays,
        ?Subscription $subscription = null,
    ): Invoice {
        return DB::transaction(function () use ($organization, $items, $gateway, $termsDays, $subscription) {
            $subtotal = collect($items)->sum(fn ($item) => $item['quantity'] * $item['unit_amount']);
            $taxRate = (float) config('billing.tax_rate', 0);
            $tax = (int) round($subtotal * $taxRate / 100);

            $invoice = Invoice::create([
                'organization_id' => $organization->id,
                'subscription_id' => $subscription?->id,
                'number' => 'TMP-'.Str::random(20),
                'status' => InvoiceStatus::Open,
                'currency' => config('billing.currency', 'USD'),
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax' => $tax,
                'total' => $subtotal + $tax,
                'billing_details' => [
                    'name' => $organization->billing_name ?: $organization->name,
                    'email' => $this->billingEmail($organization),
                    'address' => $organization->billing_address,
                    'tax_id' => $organization->tax_id,
                ],
                'period_start' => $subscription?->current_period_start,
                'period_end' => $subscription?->current_period_end,
                'due_at' => now()->addDays($termsDays),
                'gateway' => $gateway,
            ]);

            $invoice->update(['number' => sprintf('INV-%s-%06d', now()->format('Y'), $invoice->id)]);

            foreach ($items as $item) {
                $invoice->items()->create($item + ['amount' => $item['quantity'] * $item['unit_amount']]);
            }

            if ($invoice->total === 0) {
                $invoice->update(['status' => InvoiceStatus::Paid, 'paid_at' => now()]);
            }

            Audit::log('billing.invoice_issued', $invoice, ['number' => $invoice->number, 'total' => $invoice->total], $organization);

            DB::afterCommit(function () use ($invoice) {
                if ($invoice->status === InvoiceStatus::Open && ($email = $invoice->billing_details['email'] ?? null)) {
                    Notification::route('mail', $email)->notify(new InvoiceIssued($invoice));
                }
            });

            return $invoice;
        });
    }

    public function markPaid(Invoice $invoice, ?string $reference = null): void
    {
        if ($invoice->status !== InvoiceStatus::Open) {
            throw new InvalidArgumentException("Invoice {$invoice->number} is {$invoice->status->value}, not open.");
        }

        DB::transaction(function () use ($invoice, $reference) {
            $invoice->update([
                'status' => InvoiceStatus::Paid,
                'paid_at' => now(),
                'payment_reference' => $reference,
            ]);

            $this->restoreIfSettled($invoice);

            Audit::log('billing.invoice_paid', $invoice, ['number' => $invoice->number, 'reference' => $reference], $invoice->organization);
        });
    }

    public function void(Invoice $invoice): void
    {
        $invoice->update(['status' => InvoiceStatus::Void]);
        $this->restoreIfSettled($invoice);
        Audit::log('billing.invoice_voided', $invoice, ['number' => $invoice->number], $invoice->organization);
    }

    /**
     * Reactivate an overdue or suspended subscription once nothing is owed.
     */
    private function restoreIfSettled(Invoice $invoice): void
    {
        $subscription = $invoice->subscription;

        if ($subscription && in_array($subscription->status, [SubscriptionStatus::PastDue, SubscriptionStatus::Suspended], true)
            && ! $subscription->invoices()->open()->exists()) {
            $subscription->update(['status' => SubscriptionStatus::Active]);
        }
    }

    /**
     * Daily run: renew subscriptions whose period ended, end cancelled ones,
     * and flag or suspend those with overdue invoices.
     */
    public function runRenewals(): array
    {
        $stats = ['renewed' => 0, 'ended' => 0, 'past_due' => 0, 'suspended' => 0];
        $graceDays = (int) config('billing.grace_days', 7);

        Subscription::dueForRenewal()->with('organization')->each(function (Subscription $subscription) use (&$stats) {
            if ($subscription->cancel_at_period_end) {
                $subscription->update(['status' => SubscriptionStatus::Canceled, 'ended_at' => now()]);
                Audit::log('billing.subscription_ended', $subscription, ['plan' => $subscription->plan], $subscription->organization);
                $stats['ended']++;

                return;
            }

            $this->gateway($subscription->gateway)->renew($subscription);
            $stats['renewed']++;
        });

        Subscription::whereIn('status', [SubscriptionStatus::Active, SubscriptionStatus::PastDue])
            ->whereHas('invoices', fn ($q) => $q->open()->where('due_at', '<', now()))
            ->with(['invoices' => fn ($q) => $q->open()->orderBy('due_at')])
            ->each(function (Subscription $subscription) use (&$stats, $graceDays) {
                $oldest = $subscription->invoices->first();

                if ($oldest->due_at->copy()->addDays($graceDays)->isPast()) {
                    $subscription->update(['status' => SubscriptionStatus::Suspended]);
                    Audit::log('billing.subscription_suspended', $subscription, ['invoice' => $oldest->number], $subscription->organization);
                    $stats['suspended']++;
                } elseif ($subscription->status !== SubscriptionStatus::PastDue) {
                    $subscription->update(['status' => SubscriptionStatus::PastDue]);
                    $stats['past_due']++;
                }
            });

        return $stats;
    }

    public function billingEmail(Organization $organization): ?string
    {
        return $organization->billing_email ?: $organization->owner?->email;
    }
}
