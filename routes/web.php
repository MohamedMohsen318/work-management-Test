<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('home') : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:20,1');
});

Route::middleware('auth')->group(function () {
    Route::get('home', DashboardController::class)->name('home');

    Route::get('tickets', [TicketController::class, 'index'])
        ->middleware('can:viewAny,App\Models\Ticket')
        ->name('tickets.index');

    Route::get('tickets/create', [TicketController::class, 'create'])
        ->middleware('can:viewAny,App\Models\Ticket')
        ->name('tickets.create');

    Route::post('tickets', [TicketController::class, 'store'])
        ->middleware('can:viewAny,App\Models\Ticket')
        ->name('tickets.store');

    Route::get('tickets/{ticket}', [TicketController::class, 'show'])
        ->middleware('can:viewAny,App\Models\Ticket')
        ->name('tickets.show');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('users', [UserController::class, 'index'])
        ->middleware('can:viewAny,App\Models\User')
        ->name('admin.users.index');
});
