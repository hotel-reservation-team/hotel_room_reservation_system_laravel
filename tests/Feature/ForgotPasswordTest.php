<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sends_a_reset_link_and_stores_only_a_hashed_token(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'guest@example.com']);

        $this->postJson('/api/forgot-password', ['email' => $user->email])
            ->assertOk()
            ->assertJsonPath('message', 'A password reset link has been sent to your email address.');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $storedToken = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');

            return is_string($storedToken) && Hash::check($notification->token, $storedToken);
        });
    }

    public function test_it_rejects_invalid_email_addresses(): void
    {
        $this->postJson('/api/forgot-password', ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_it_returns_not_found_when_the_account_does_not_exist(): void
    {
        $this->postJson('/api/forgot-password', ['email' => 'missing@example.com'])
            ->assertNotFound()
            ->assertJsonPath('message', 'No account was found for that email address.');
    }
}
