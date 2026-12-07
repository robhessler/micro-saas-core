<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Billing\BillingController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Organizations\AuditLogController;
use App\Http\Controllers\Organizations\InvitationController;
use App\Http\Controllers\Organizations\MemberController;
use App\Http\Controllers\Organizations\OrganizationController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('/health', HealthController::class)->name('health');

Route::post('/demo/login/{persona}', [DemoController::class, 'login'])
    ->middleware(['guest', 'throttle:30,1'])
    ->name('demo.login');

Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');

Route::post('/billing/webhook/{gateway}', [BillingController::class, 'webhook'])
    ->withoutMiddleware(ValidateCsrfToken::class)
    ->name('billing.webhook');

Route::middleware(['auth', 'verified', 'organization'])->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');

    Route::post('/invitations/{token}/accept', [InvitationController::class, 'accept'])->name('invitations.accept');

    Route::get('/organizations/create', [OrganizationController::class, 'create'])->name('organizations.create');
    Route::post('/organizations', [OrganizationController::class, 'store'])->name('organizations.store');
    Route::put('/organizations/{organization}/switch', [OrganizationController::class, 'switch'])->name('organizations.switch');

    Route::get('/organization', [OrganizationController::class, 'settings'])->name('organizations.settings');
    Route::put('/organization', [OrganizationController::class, 'update'])->name('organizations.update');
    Route::put('/organization/members/{member}', [MemberController::class, 'update'])->name('organizations.members.update');
    Route::delete('/organization/members/{member}', [MemberController::class, 'destroy'])->name('organizations.members.destroy');
    Route::post('/organization/invitations', [InvitationController::class, 'store'])->name('organizations.invitations.store');
    Route::delete('/organization/invitations/{invitation}', [InvitationController::class, 'destroy'])->name('organizations.invitations.destroy');
    Route::get('/organization/audit', [AuditLogController::class, 'index'])->name('organizations.audit');

    if (config('billing.enabled')) {
        Route::get('/billing', [BillingController::class, 'show'])->name('billing.show');
        Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
        Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
        Route::post('/billing/resume', [BillingController::class, 'resume'])->name('billing.resume');
        Route::put('/billing/details', [BillingController::class, 'updateDetails'])->name('billing.details');
        Route::get('/billing/invoices/{invoice}', [BillingController::class, 'invoice'])->name('billing.invoices.show');
    }

    Route::redirect('/settings', '/settings/profile');
    Route::view('/settings/profile', 'settings.profile')->name('settings.profile');
    Route::view('/settings/security', 'settings.security')
        ->middleware('password.confirm')
        ->name('settings.security');
});

Route::post('/impersonation/stop', [Admin\UserController::class, 'stopImpersonating'])
    ->middleware('auth')
    ->name('impersonation.stop');

Route::middleware(['auth', 'verified', 'can:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
    Route::post('/users/{user}/impersonate', [Admin\UserController::class, 'impersonate'])->name('users.impersonate');
    Route::post('/users/{user}/toggle-admin', [Admin\UserController::class, 'toggleAdmin'])->name('users.toggle-admin');

    Route::get('/organizations', [Admin\OrganizationController::class, 'index'])->name('organizations.index');
    Route::get('/organizations/{organization}', [Admin\OrganizationController::class, 'show'])->name('organizations.show');

    Route::get('/invoices', [Admin\InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [Admin\InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/invoices/{invoice}/paid', [Admin\InvoiceController::class, 'markPaid'])->name('invoices.paid');
    Route::post('/invoices/{invoice}/void', [Admin\InvoiceController::class, 'void'])->name('invoices.void');

    Route::get('/features', [Admin\FeatureFlagController::class, 'index'])->name('features.index');
    Route::post('/features', [Admin\FeatureFlagController::class, 'store'])->name('features.store');
    Route::put('/features/{flag}', [Admin\FeatureFlagController::class, 'update'])->name('features.update');
    Route::delete('/features/{flag}', [Admin\FeatureFlagController::class, 'destroy'])->name('features.destroy');

    Route::get('/jobs', [Admin\SystemController::class, 'jobs'])->name('jobs');
    Route::post('/jobs/{uuid}/retry', [Admin\SystemController::class, 'retryJob'])->name('jobs.retry');
    Route::delete('/jobs/{uuid}', [Admin\SystemController::class, 'forgetJob'])->name('jobs.forget');
    Route::get('/audit', [Admin\SystemController::class, 'audit'])->name('audit');
    Route::get('/logs', [Admin\SystemController::class, 'logs'])->name('logs');
    Route::get('/health', [Admin\SystemController::class, 'health'])->name('health');
});
