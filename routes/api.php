<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\RoomTypeController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\RoomAvailabilityController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\CheckInController;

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

Route::middleware(['auth:sanctum', 'admin'])
    ->prefix('admin')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::apiResource('rooms', RoomController::class);
        Route::patch('/rooms/{room}/status', [RoomController::class, 'updateStatus']);
        Route::apiResource('room-types', RoomTypeController::class);
        Route::post('/reservations/{reservation}/deposit-payment', [
            PaymentController::class,
            'recordDepositPayment',
        ]);
        Route::post('/reservations/{reservation}/check-in-payment', [
            PaymentController::class,
            'recordCheckInPayment',
        ]);
        Route::post('/reservations/{reservation}/check-in', [
            CheckInController::class,
            'checkIn',
        ]);
        Route::apiResource('reservations', ReservationController::class);
        Route::get('/reservations/lookup/{reservation_code}', [ReservationController::class, 'lookup']);
    });
