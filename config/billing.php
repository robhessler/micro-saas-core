<?php

use App\Billing\Gateways\ManualGateway;

return [

    /*
    | Turn billing off entirely for internal apps. Routes, menus and plan
    | checks disappear, and every organization is treated as subscribed.
    */
    'enabled' => env('BILLING_ENABLED', true),

    /*
    | Which payment gateway new subscriptions use. "manual" needs no outside
    | service: it issues invoices that are paid by bank transfer or cheque and
    | marked paid by an admin. Add card gateways under "gateways".
    */
    'gateway' => env('BILLING_GATEWAY', 'manual'),

    'gateways' => [
        'manual' => [
            'class' => ManualGateway::class,
            // Days a customer has to pay an invoice.
            'payment_terms_days' => env('BILLING_PAYMENT_TERMS_DAYS', 14),
            // Shown on invoices: how to pay.
            'payment_instructions' => env('BILLING_PAYMENT_INSTRUCTIONS', 'Pay by bank transfer, quoting the invoice number.'),
        ],
    ],

    'currency' => env('BILLING_CURRENCY', 'USD'),

    // Days an unpaid invoice can be overdue before the subscription is suspended.
    'grace_days' => env('BILLING_GRACE_DAYS', 7),

    // Free trial length for new subscriptions; 0 for none.
    'trial_days' => env('BILLING_TRIAL_DAYS', 14),

    // Seller details printed on invoices.
    'seller' => [
        'name' => env('BILLING_SELLER_NAME', env('APP_NAME')),
        'address' => env('BILLING_SELLER_ADDRESS', ''),
        'tax_id' => env('BILLING_SELLER_TAX_ID', ''),
        'email' => env('BILLING_SELLER_EMAIL', env('MAIL_FROM_ADDRESS')),
    ],

    // Tax rate applied to invoices, as a percentage. 0 for none.
    'tax_rate' => env('BILLING_TAX_RATE', 0),

    /*
    | Plans. Prices are in the smallest currency unit (cents). "limits" are
    | read with $organization->planLimit('members'); null means unlimited.
    | The plan named in "default_plan" applies to organizations with no
    | active subscription.
    */
    'default_plan' => 'free',

    'plans' => [
        'free' => [
            'name' => 'Free',
            'description' => 'For trying things out.',
            'prices' => ['month' => 0, 'year' => 0],
            'features' => ['Up to 3 members', 'Community support'],
            'limits' => ['members' => 3],
        ],
        'pro' => [
            'name' => 'Pro',
            'description' => 'For small teams.',
            'prices' => ['month' => 1900, 'year' => 19000],
            'features' => ['Up to 10 members', 'Email support'],
            'limits' => ['members' => 10],
        ],
        'business' => [
            'name' => 'Business',
            'description' => 'For growing companies.',
            'prices' => ['month' => 4900, 'year' => 49000],
            'features' => ['Unlimited members', 'Priority support', 'Audit log export'],
            'limits' => ['members' => null],
        ],
    ],

];
