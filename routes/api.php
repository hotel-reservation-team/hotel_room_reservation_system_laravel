
<?php

use App\Http\Controllers\Auth\AuthController;

use App\Http\Controllers\RoomAvailabilityController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\PasswordController;

Route::get('/cors-debug', function () {
    return response()->json([
        'environment' => app()->environment(),
        'cors_origins' => config('cors.allowed_origins'),
        'cors_paths' => config('cors.paths'),
    ]);
});
Route::get('/cors-debug', function () {
    return response()->json([
        'environment' => app()->environment(),

        'cors_origins' => config('cors.allowed_origins'),

        'cors_paths' => config('cors.paths'),

        'global_middleware' => app(
            \Illuminate\Foundation\Http\Kernel::class
        )->getMiddleware(),
    ]);
});

Route::post('/forgot-password', [
    PasswordController::class,
    'sendResetLinkApi'
]);

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/login', [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);
Route::post('/reset-password', [
    PasswordController::class,
    'updatePasswordApi'
]);

Route::get('/rooms/availability', [RoomAvailabilityController::class, 'index']);
