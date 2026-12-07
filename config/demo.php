<?php

return [

    /*
    | Demo mode turns this install into a public, self-resetting showcase:
    | one-click logins, a banner, sample data, and a scheduled wipe.
    | NEVER enable it on an install with real customer data: demo:reset
    | deletes everything in the database.
    */
    'enabled' => env('DEMO_MODE', false),

    // Minutes between automatic resets (scheduler). 0 turns automatic resets off.
    'reset_every_minutes' => env('DEMO_RESET_MINUTES', 60),

    // Send real email in demo mode. Off by default so invites can't be abused.
    'allow_mail' => env('DEMO_ALLOW_MAIL', false),

    'password' => env('DEMO_PASSWORD', 'demo-password'),

    /*
    | One-click logins shown on the login page. "role" is the persona's role
    | in the demo organization; "admin" also opens /admin.
    */
    'personas' => [
        'owner' => ['name' => 'Olivia Owner', 'email' => 'owner@demo.test', 'role' => 'owner', 'admin' => false, 'blurb' => 'Owns the company account and billing'],
        'admin' => ['name' => 'Adam Admin', 'email' => 'admin@demo.test', 'role' => 'admin', 'admin' => false, 'blurb' => 'Manages the team'],
        'member' => ['name' => 'Mia Member', 'email' => 'member@demo.test', 'role' => 'member', 'admin' => false, 'blurb' => 'Everyday user'],
        'staff' => ['name' => 'Sam Staff', 'email' => 'staff@demo.test', 'role' => 'member', 'admin' => true, 'blurb' => 'Platform operator with /admin'],
    ],

    /*
    | Route names blocked in demo mode so visitors can't lock others out.
    */
    'blocked_routes' => [
        'user-password.update',
        'user-profile-information.update',
        'two-factor.enable',
        'two-factor.disable',
        'two-factor.confirm',
        'two-factor.regenerate-recovery-codes',
        'password.email',
        'password.update',
        'admin.users.toggle-admin',
    ],

];
