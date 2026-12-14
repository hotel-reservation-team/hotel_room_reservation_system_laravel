<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\RoomAvailabilityController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\RoomTypeController;

Route::post('/forgot-password', [
    PasswordController::class,
    'sendResetLinkApi'
]);

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->post('/logout', [
    AuthController::class,
    'logout'
]);

Route::post('/reset-password', [
    PasswordController::class,
    'updatePasswordApi'
]);

Route::get('/rooms/availability', [
    RoomAvailabilityController::class,
    'index'
]);

Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::apiResource('rooms', RoomController::class);
    Route::patch('/rooms/{room}/status', [RoomController::class, 'updateStatus']);
});
Route::middleware(['auth:sanctum', 'admin'])->get('/admin/dashboard', [
    DashboardController::class,
    'index',


    Route::apiResource('room-types', RoomTypeController::class)
]);

    Route::get('/dashboard', [
        DashboardController::class,
        'index'
    ]);

    Route::apiResource('room-types', RoomTypeController::class);

