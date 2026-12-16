<?php

use App\Http\Controllers\OrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\CollaboratorController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\SeatPlanController;
use App\Http\Controllers\TestMailController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\EventController;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('admin', [AdminController::class, 'index'])
    ->middleware(['auth', 'verified', 'can:admin'])
    ->name('admin');
Route::put('admin/alias-event', [AdminController::class, 'updateAliasEvent'])
    ->middleware(['auth', 'verified', 'can:admin'])
    ->name('admin.alias-event');
Route::put('admin/users/{user}/admin', [AdminController::class, 'updateUserAdmin'])
    ->middleware(['auth', 'verified', 'can:admin'])
    ->name('admin.user-admin');

Route::get('event/create', [EventController::class, 'create'])
    ->middleware(['auth', 'verified'])
    ->name('event.create');
Route::post('event', [EventController::class, 'store'])
    ->middleware(['auth', 'verified'])
    ->name('event.store');
Route::get('event/{event:url_slug}/manage', [EventController::class, 'manage'])
    ->middleware(['auth', 'verified'])
    ->name('event.manage');
Route::get('event/{event:url_slug}/print', [EventController::class, 'print'])
    ->middleware(['auth', 'verified'])
    ->name('event.print');
Route::get('event/{event:url_slug}/edit', [EventController::class, 'edit'])
    ->middleware(['auth', 'verified'])
    ->name('event.edit');
Route::put('event/{event:url_slug}', [EventController::class, 'update'])
    ->middleware(['auth', 'verified'])
    ->name('event.update');

// Ticket management routes
Route::post('event/{event:url_slug}/ticket', [TicketController::class, 'store'])
    ->middleware(['auth', 'verified'])
    ->name('ticket.store');
Route::put('event/{event:url_slug}/ticket/{ticket}', [TicketController::class, 'update'])
    ->middleware(['auth', 'verified'])
    ->name('ticket.update');
Route::delete('event/{event:url_slug}/ticket/{ticket}', [TicketController::class, 'destroy'])
    ->middleware(['auth', 'verified'])
    ->name('ticket.destroy');

// Collaborator management routes
Route::post('event/{event:url_slug}/collaborator', [CollaboratorController::class, 'store'])
    ->middleware(['auth', 'verified'])
    ->name('collaborator.store');
Route::put('event/{event:url_slug}/collaborator/{user}', [CollaboratorController::class, 'update'])
    ->middleware(['auth', 'verified'])
    ->name('collaborator.update');
Route::delete('event/{event:url_slug}/collaborator/{user}', [CollaboratorController::class, 'destroy'])
    ->middleware(['auth', 'verified'])
    ->name('collaborator.destroy');

Route::post('event/{event:url_slug}/order', [OrderController::class, 'store'])->middleware('throttle:10,1')->name('order.store');
Route::get('event/{event:url_slug}/order', [OrderController::class, 'create'])->name('order.create');
Route::get('event/{event:url_slug}', [EventController::class, 'show'])->name('event.show');
Route::put('event/{event:url_slug}/redirect-when-ended', [EventController::class, 'updateRedirectWhenEnded'])
    ->middleware(['auth', 'verified'])
    ->name('event.redirect-when-ended');

Route::get('order/{order:url_slug}', [OrderController::class, 'sent'])->name('order.sent');

Route::post('order/{order:url_slug}/confirm', [OrderController::class, 'confirmOrder'])->middleware(['auth'])->name('order.confirm.post');
Route::post('order/{order:url_slug}/cancel', [OrderController::class, 'cancelOrder'])->middleware(['auth'])->name('order.cancel');
Route::post('order/{order:url_slug}/reservation/{reservation}/cancel', [OrderController::class, 'cancelReservation'])->middleware(['auth'])->name('reservation.cancel');

// Reservation QR code scanning routes (for staff members)
Route::get('reservation/{qrCode}', [ReservationController::class, 'show'])->middleware(['auth', 'verified'])->name('reservation.show');
Route::get('event/{event:url_slug}/seats', [ReservationController::class, 'seats'])->middleware(['auth', 'verified'])->name('event.seats');
Route::put('event/{event:url_slug}/reservation/{reservation}/seat', [ReservationController::class, 'changeSeat'])->middleware(['auth', 'verified'])->name('reservation.change-seat');

// Seat plan editor: per-event seats added on top of the location's map
Route::get('event/{event:url_slug}/seat-plan', [SeatPlanController::class, 'edit'])->middleware(['auth', 'verified'])->name('event.seat-plan');
Route::put('event/{event:url_slug}/seat-plan', [SeatPlanController::class, 'update'])->middleware(['auth', 'verified'])->name('event.seat-plan.update');

// Test e-mail with a dummy QR code, sent to the logged-in user
Route::post('event/{event:url_slug}/test-mail', TestMailController::class)->middleware(['auth', 'verified', 'throttle:5,1'])->name('event.test-mail');

// CSV import routes
Route::get('event/{event:url_slug}/import-csv', [OrderController::class, 'showImportCsv'])->middleware(['auth'])->name('event.import-csv');
Route::post('event/{event:url_slug}/import-csv/preview', [OrderController::class, 'previewCsv'])->middleware(['auth'])->name('event.import-csv.preview');
Route::post('event/{event:url_slug}/import-csv/confirm', [OrderController::class, 'confirmCsv'])->middleware(['auth'])->name('event.import-csv.confirm');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
