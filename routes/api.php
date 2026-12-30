<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\RoomTypeController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\CheckInController;
use App\Http\Controllers\Admin\CheckoutController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\RoomAvailabilityController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/forgot-password', [
    PasswordController::class,
    'sendResetLinkApi',
]);

Route::post('/reset-password', [
    PasswordController::class,
    'updatePasswordApi',
]);

Route::post('/login', [AuthController::class, 'login']);

Route::get('/rooms/availability', [
    RoomAvailabilityController::class,
    'index',
]);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', [AuthController::class, 'logout']);
});

// Admin only

Route::middleware(['auth:sanctum', 'active', 'admin'])
    ->prefix('admin')
    ->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'index']);

        Route::apiResource('rooms', RoomController::class);

        Route::patch('/rooms/{room}/status', [
            RoomController::class,
            'updateStatus',
        ]);

        Route::apiResource('room-types', RoomTypeController::class);

        Route::apiResource('staff', StaffController::class)
            ->except(['destroy']);

        Route::patch('/staff/{staff}/status', [
            StaffController::class,
            'updateStatus',
        ]);
        Route::post(
            '/reservations/{reservation:reservation_code}/check-in',
            [CheckInController::class, 'checkIn']
        )->name('admin.reservations.check-in');
    });


// Admin and Receptionist

Route::middleware([
    'auth:sanctum',
    'active',
    'admin_or_receptionist',
])
    ->prefix('operations')
    ->group(function () {

        Route::apiResource('reservations', ReservationController::class)
            ->except(['destroy']);

        Route::get('/reservations/lookup/{reservation_code}', [
            ReservationController::class,
            'lookup',
        ]);

        Route::post('/reservations/{reservation}/deposit-payment', [
            PaymentController::class,
            'recordDepositPayment',
        ]);

        Route::post('/reservations/{reservation}/check-in-payment', [
            PaymentController::class,
            'recordCheckInPayment',
        ]);

        Route::post(
            '/reservations/{reservation:reservation_code}/check-in',
            [CheckInController::class, 'checkIn']
        );

        Route::post('/reservations/{reservation:reservation_code}/check-out', [
            CheckoutController::class,
            'checkOut',
        ]);
    });
