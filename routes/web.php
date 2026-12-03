<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\OrganisationController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// The emailed invitation link is public; accepting it needs an account.
Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
Route::post('/invitations/{token}/accept', [InvitationController::class, 'accept'])->middleware('auth')->name('invitations.accept');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [OrganisationController::class, 'home'])->name('home');
    Route::get('/organisations', [OrganisationController::class, 'index'])->name('organisations.index');
    Route::get('/organisations/create', [OrganisationController::class, 'create'])->name('organisations.create');
    Route::post('/organisations', [OrganisationController::class, 'store'])->name('organisations.store');
    Route::post('/organisations/{slug}/switch', [OrganisationController::class, 'switch'])->name('organisations.switch');

    Route::prefix('t/{tenant}')->middleware('tenant')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::resource('projects', ProjectController::class)->except(['create', 'edit']);

        Route::get('/members', [MemberController::class, 'index'])->name('members.index');
        Route::post('/members/leave', [MemberController::class, 'leave'])->name('members.leave');
        Route::patch('/members/{membership}', [MemberController::class, 'update'])->name('members.update');
        Route::delete('/members/{membership}', [MemberController::class, 'destroy'])->name('members.destroy');
        Route::post('/members/{membership}/transfer', [MemberController::class, 'transfer'])->name('members.transfer');

        Route::post('/invitations', [InvitationController::class, 'store'])->name('invitations.store');
        Route::delete('/invitations/{invitation}', [InvitationController::class, 'destroy'])->name('invitations.destroy');

        Route::get('/audit', AuditController::class)->name('audit.index');
        Route::get('/billing', [BillingController::class, 'show'])->name('billing.show');
        Route::put('/billing', [BillingController::class, 'update'])->name('billing.update');
    });
});
