<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        $b = Business::create(['name' => 'alpha', 'slug' => 'alpha']);

        return User::create([
            'business_id' => $b->id,
            'name'        => 'Ali',
            'email'       => 'ali@alpha.com',
            'password'    => 'old-password-1',
        ]);
    }

    private function body(string $token, string $password = 'new-password-1', ?string $confirm = null): array
    {
        return [
            'token'                 => $token,
            'email'                 => 'ali@alpha.com',
            'password'              => $password,
            'password_confirmation' => $confirm ?? $password,
        ];
    }

    public function test_link_is_sent_to_a_registered_email(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->postJson('/api/forgot-password', ['email' => 'ali@alpha.com'])->assertOk();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_unknown_email_gets_the_same_answer_and_no_mail(): void
    {
        Notification::fake();
        $this->user();

        $known = $this->postJson('/api/forgot-password', ['email' => 'ali@alpha.com'])->json('message');
        $unknown = $this->postJson('/api/forgot-password', ['email' => 'nobody@x.com'])->assertOk()->json('message');

        $this->assertSame($known, $unknown);
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_link_points_to_the_frontend(): void
    {
        Notification::fake();
        config(['services.frontend_url' => 'http://front.test']);
        $user = $this->user();

        $this->postJson('/api/forgot-password', ['email' => 'ali@alpha.com'])->assertOk();

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $url = $notification->toMail($user)->actionUrl;

            return str_starts_with($url, 'http://front.test/reset-password?token=')
                && str_contains($url, 'email=' . urlencode('ali@alpha.com'));
        });
    }

    public function test_password_can_be_reset_and_old_logins_end(): void
    {
        $user = $this->user();
        $user->createToken('auth');
        $token = Password::createToken($user);

        $this->postJson('/api/reset-password', $this->body($token))->assertOk();

        $this->assertSame(0, $user->tokens()->count());
        $this->postJson('/api/login', ['email' => 'ali@alpha.com', 'password' => 'new-password-1'])->assertOk();
        $this->postJson('/api/login', ['email' => 'ali@alpha.com', 'password' => 'old-password-1'])->assertStatus(422);
    }

    public function test_wrong_or_reused_token_is_rejected(): void
    {
        $user = $this->user();
        $token = Password::createToken($user);

        $this->postJson('/api/reset-password', $this->body('wrong-token'))->assertStatus(422);
        $this->postJson('/api/reset-password', $this->body($token))->assertOk();
        $this->postJson('/api/reset-password', $this->body($token))->assertStatus(422);
    }

    public function test_short_or_mismatched_password_is_rejected(): void
    {
        $user = $this->user();
        $token = Password::createToken($user);

        $this->postJson('/api/reset-password', $this->body($token, 'short'))
            ->assertStatus(422)->assertJsonValidationErrors('password');

        $this->postJson('/api/reset-password', $this->body($token, 'new-password-1', 'different-1'))
            ->assertStatus(422)->assertJsonValidationErrors('password');
    }
}