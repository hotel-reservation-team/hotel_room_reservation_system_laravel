
<?php

use App\Http\Controllers\Auth\AuthController;

use App\Http\Controllers\RoomAvailabilityController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\PasswordController;


Route::get('/cors-debug', function () {
    $kernel = app(\Illuminate\Contracts\Http\Kernel::class);

    $reflection = new \ReflectionClass($kernel);
    $property = $reflection->getProperty('middleware');
    $property->setAccessible(true);

    return response()->json([
        'environment' => app()->environment(),
        'cors_origins' => config('cors.allowed_origins'),
        'cors_paths' => config('cors.paths'),
        'received_origin' => request()->header('Origin'),
        'request_method' => request()->method(),
        'global_middleware' => $property->getValue($kernel),
        'request_path' => request()->path(),
'matches_api_path' => request()->is('api/*'),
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
