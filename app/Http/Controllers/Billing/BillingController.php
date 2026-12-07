<?php

namespace App\Http\Controllers\Billing;

use App\Billing\Billing;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class BillingController extends Controller
{
    public function __construct(private Billing $billing) {}

    public function show(Request $request): View
    {
        $organization = $request->user()->currentOrganization;
        Gate::authorize('billing.manage', $organization);

        return view('billing.show', [
            'organization' => $organization,
            'subscription' => $organization->subscription,
            'currentPlan' => $organization->plan(),
            'plans' => $this->billing->plans(),
            'invoices' => $organization->invoices()->latest('id')->limit(24)->get(),
        ]);
    }

    public function subscribe(Request $request): RedirectResponse|Response
    {
        $organization = $request->user()->currentOrganization;
        Gate::authorize('billing.manage', $organization);

        $data = $request->validate([
            'plan' => ['required', Rule::in($this->billing->plans()->reject->isFree()->keys())],
            'interval' => ['required', Rule::in(Billing::INTERVALS)],
        ]);
        $plan = $this->billing->plan($data['plan']);

        if ($subscription = $organization->subscription) {
            $this->billing->gateway($subscription->gateway)->swap($subscription, $plan, $data['interval']);
            Audit::log('billing.plan_changed', $subscription, $data, $organization);

            return back()->with('status', "You're now on the {$plan->name} plan. The new price applies from your next invoice.");
        }

        $response = $this->billing->gateway()->subscribe($organization, $plan, $data['interval']);

        return $response ?? back()->with('status', "You're subscribed to the {$plan->name} plan.");
    }

    public function cancel(Request $request): RedirectResponse
    {
        $organization = $request->user()->currentOrganization;
        Gate::authorize('billing.manage', $organization);
        $subscription = $organization->subscription ?? abort(404);

        $this->billing->gateway($subscription->gateway)->cancel($subscription);
        Audit::log('billing.subscription_canceled', $subscription, [], $organization);

        return back()->with('status', 'Your subscription will end on '.$subscription->current_period_end->toFormattedDateString().'.');
    }

    public function resume(Request $request): RedirectResponse
    {
        $organization = $request->user()->currentOrganization;
        Gate::authorize('billing.manage', $organization);
        $subscription = $organization->subscription ?? abort(404);

        $this->billing->gateway($subscription->gateway)->resume($subscription);
        Audit::log('billing.subscription_resumed', $subscription, [], $organization);

        return back()->with('status', 'Your subscription will continue.');
    }

    public function updateDetails(Request $request): RedirectResponse
    {
        $organization = $request->user()->currentOrganization;
        Gate::authorize('billing.manage', $organization);

        $data = $request->validateWithBag('billingDetails', [
            'billing_name' => ['nullable', 'string', 'max:255'],
            'billing_email' => ['nullable', 'email', 'max:255'],
            'billing_address' => ['nullable', 'string', 'max:1000'],
            'tax_id' => ['nullable', 'string', 'max:64'],
        ]);

        $organization->update($data);
        Audit::log('billing.details_updated', $organization, [], $organization);

        return back()->with('status', 'Billing details saved.');
    }

    public function invoice(Request $request, Invoice $invoice): View
    {
        $organization = $request->user()->currentOrganization;
        abort_unless($invoice->organization_id === $organization->id, 404);
        Gate::authorize('billing.manage', $organization);

        return view('billing.invoice', ['invoice' => $invoice->load('items')]);
    }

    public function webhook(Request $request, string $gateway): Response
    {
        abort_unless(config("billing.gateways.{$gateway}"), 404);

        return $this->billing->gateway($gateway)->handleWebhook($request);
    }
}
