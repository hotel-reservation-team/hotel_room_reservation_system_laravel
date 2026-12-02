<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

// Laravel's password broker includes this named URL in the reset email.
// The client application can replace this route with its reset-password page.
Route::get('/reset-password/{token}', function (string $token) {
    return response()->json([
        'message' => 'Use this token with the password reset endpoint.',
        'token' => $token,
    ]);
})->name('password.reset');
