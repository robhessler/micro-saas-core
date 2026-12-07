<?php

use App\Http\Controllers\Organizations\AuditLogController;
use App\Http\Controllers\Organizations\InvitationController;
use App\Http\Controllers\Organizations\MemberController;
use App\Http\Controllers\Organizations\OrganizationController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');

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

    Route::redirect('/settings', '/settings/profile');
    Route::view('/settings/profile', 'settings.profile')->name('settings.profile');
    Route::view('/settings/security', 'settings.security')
        ->middleware('password.confirm')
        ->name('settings.security');
});
