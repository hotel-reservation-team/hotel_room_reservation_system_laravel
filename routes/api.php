
<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\RoomAvailabilityController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
