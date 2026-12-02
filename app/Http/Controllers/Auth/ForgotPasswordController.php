<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Throwable;

class ForgotPasswordController extends Controller
{
    /**
     * Create and email a password reset link for an existing account.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        if (! User::where('email', $validated['email'])->exists()) {
            return response()->json([
                'message' => 'No account was found for that email address.',
            ], 404);
        }

        try {
            $status = Password::sendResetLink(['email' => $validated['email']]);
        } catch (Throwable $exception) {
            Log::error('Unable to send password reset link.', [
                'email' => $validated['email'],
                'exception' => $exception,
            ]);

            return response()->json([
                'message' => 'Unable to send the password reset link. Please try again later.',
            ], 500);
        }

        if ($status === Password::RESET_LINK_SENT) {
            return response()->json([
                'message' => 'A password reset link has been sent to your email address.',
            ]);
        }

        if ($status === Password::RESET_THROTTLED) {
            return response()->json([
                'message' => 'Please wait before requesting another password reset link.',
            ], 429);
        }

        return response()->json([
            'message' => 'Unable to create a password reset link. Please try again later.',
        ], 500);
    }
}
