<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // "Remember me" keeps a recaller cookie for 30 days after the session ends.
        Auth::guard('web')->setRememberDuration(60 * 24 * 30);

        Gate::before(function (?User $user, string $ability) {
            return $user?->hasRole(Role::SuperAdmin) ? true : null;
        });

        // The reset link opens the Vue page instead of a server-side form.
        ResetPassword::createUrlUsing(function (object $notifiable, string $token): string {
            return rtrim((string) config('app.url'), '/').'/auth/reset-password/'.$token
                .'?email='.urlencode($notifiable->getEmailForPasswordReset());
        });
    }
}
