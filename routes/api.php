
<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\RoomAvailabilityController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/cors-debug', function () {
    // Get Laravel HTTP Kernel
    $kernel = app(\Illuminate\Contracts\Http\Kernel::class);

    // Inspect global middleware
    $reflection = new \ReflectionClass($kernel);
    $property = $reflection->getProperty('middleware');
    $property->setAccessible(true);

    // Create a simulated CORS preflight request
    $testRequest = Request::create(
        '/api/login',
        'OPTIONS',
        [],
        [],
        [],
        [
            'HTTP_ORIGIN' => 'https://hotel-reservation-frontend-seven.vercel.app',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type,authorization',
        ]
    );

    // Test HandleCors directly
    $testResponse = app(
        \Illuminate\Http\Middleware\HandleCors::class
    )->handle($testRequest, function ($request) {
        return response('', 200);
    });

    return response()->json([
        'environment' => app()->environment(),

        'cors_origins' => config('cors.allowed_origins'),
        'cors_paths' => config('cors.paths'),

        'received_origin' => request()->header('Origin'),
        'request_method' => request()->method(),
        'request_path' => request()->path(),
        'matches_api_path' => request()->is('api/*'),

        'global_middleware' => $property->getValue($kernel),

        'test_cors_status' => $testResponse->getStatusCode(),
        'test_cors_headers' => $testResponse->headers->all(),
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
