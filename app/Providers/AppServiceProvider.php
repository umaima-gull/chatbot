<?php

namespace App\Providers;
use App\Services\Replies\ReplyEngine;
use App\Services\Replies\RuleBasedReplyEngine;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
                $this->app->bind(ReplyEngine::class, RuleBasedReplyEngine::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
              // Email ka link Laravel ke bajaye React (frontend) ke page par jaye
        ResetPassword::createUrlUsing(function ($user, string $token) {
            return rtrim((string) config('services.frontend_url'), '/')
                . '/reset-password?token=' . $token
                . '&email=' . urlencode($user->getEmailForPasswordReset());
        });
    }
}
