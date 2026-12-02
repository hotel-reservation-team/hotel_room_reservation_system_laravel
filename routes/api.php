
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\PasswordController;

Route::post('/forgot-password', [
    PasswordController::class,
    'sendResetLinkApi'
]);

Route::post('/reset-password', [
    PasswordController::class,
    'updatePasswordApi'
]);
