<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CarController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/reports/pdf', [ReportController::class, 'downloadPdf'])->name('reports.pdf');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/bookings/{booking}/pdf', [BookingController::class, 'downloadPdf'])->name('bookings.pdf');
    Route::get('/bookings/quote', [BookingController::class, 'quote'])->name('bookings.quote');
    Route::resource('bookings', BookingController::class)->only(['index', 'show', 'create', 'store', 'edit', 'update']);
    Route::post('/bookings/{booking}/start', [BookingController::class, 'start'])->name('bookings.start');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/extend', [BookingController::class, 'extend'])->name('bookings.extend');
    Route::post('/bookings/{booking}/finish', [BookingController::class, 'finish'])->name('bookings.finish');
    Route::post('/bookings/{booking}/waive', [BookingController::class, 'waive'])->name('bookings.waive');
    Route::post('/bookings/{booking}/payments', [BookingController::class, 'storePayment'])->name('payments.store');

    Route::get('/customers/lookup', [BookingController::class, 'lookup'])->name('customers.lookup');
    Route::resource('customers', CustomerController::class);

    Route::get('/cars', [CarController::class, 'index'])->name('cars.index');
    Route::patch('/cars/{car}/status', [CarController::class, 'updateStatus'])->name('cars.update-status');
    Route::get('/cars/{car}/edit', [CarController::class, 'edit'])->name('cars.edit');
    Route::match(['put', 'patch'], '/cars/{car}', [CarController::class, 'update'])->name('cars.update');
});

Route::middleware(['auth', EnsureUserIsAdmin::class])->group(function () {
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::patch('/users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
    Route::patch('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/cars/{car}/rates', [CarController::class, 'rates'])->name('cars.rates');
    Route::post('/cars/{car}/rates', [CarController::class, 'storeRate'])->name('cars.rates.store');
    Route::put('/cars/{car}/rates/{rate}', [CarController::class, 'updateRate'])->name('cars.rates.update');
    Route::post('/cars/{car}/unavailabilities', [CarController::class, 'storeUnavailability'])->name('cars.unavailabilities.store');
    Route::delete('/cars/{car}/unavailabilities/{unavailability}', [CarController::class, 'destroyUnavailability'])->name('cars.unavailabilities.destroy');
    Route::patch('/cars/{car}/enable', [CarController::class, 'enable'])->name('cars.enable');

    Route::resource('cars', CarController::class)->except(['index', 'edit', 'update']);
});

require __DIR__.'/auth.php';
