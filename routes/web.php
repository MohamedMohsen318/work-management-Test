<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\TicketAttachmentController;
use App\Http\Controllers\TicketCommentController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketStatusController;
use App\Http\Controllers\TicketTaskController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('home') : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:20,1');
});

Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('auth')->group(function () {
    Route::get('home', DashboardController::class)->name('home');

    Route::get('tickets', [TicketController::class, 'index'])
        ->middleware('can:viewAny,App\Models\Ticket')
        ->name('tickets.index');

    Route::get('tickets/create', [TicketController::class, 'create'])
        ->middleware('can:create,App\Models\Ticket')
        ->name('tickets.create');

    Route::post('tickets', [TicketController::class, 'store'])
        ->middleware('can:create,App\Models\Ticket')
        ->name('tickets.store');

    Route::get('tickets/{ticket}', [TicketController::class, 'show'])
        ->name('tickets.show');

    Route::post('tickets/{ticket}/status', [TicketStatusController::class, 'update'])
        ->name('tickets.status.update');

    Route::post('tickets/{ticket}/comments', [TicketCommentController::class, 'store'])
        ->name('tickets.comments.store');

    Route::post('tickets/{ticket}/tasks', [TicketTaskController::class, 'store'])
        ->name('tickets.tasks.store');

    Route::post('tickets/{ticket}/tasks/{task}/status', [TicketTaskController::class, 'update'])
        ->name('tickets.tasks.status.update');

    Route::post('tickets/{ticket}/attachments', [TicketAttachmentController::class, 'store'])
        ->name('tickets.attachments.store');

    Route::get('tickets/{ticket}/attachments/{media}/download', [TicketAttachmentController::class, 'download'])
        ->name('tickets.attachments.download');

    Route::delete('tickets/{ticket}/attachments/{media}', [TicketAttachmentController::class, 'destroy'])
        ->name('tickets.attachments.destroy');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('users', [UserController::class, 'index'])
        ->middleware('can:viewAny,App\Models\User')
        ->name('admin.users.index');
});
