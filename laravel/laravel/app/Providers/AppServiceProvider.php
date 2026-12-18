<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Content;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Relations\Relation;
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
        // Keep PHPUnit off the sqlite files that hold the copied counters and locations.
        if ($this->app->environment('testing')) {
            config([
                'database.connections.counters.database' => ':memory:',
                'database.connections.locations.database' => ':memory:',
                'database.connections.calendar.database' => ':memory:',
                'database.connections.activity.database' => ':memory:',
            ]);
        }

        foreach (['counters', 'locations', 'calendar', 'activity'] as $name) {
            $path = config("database.connections.{$name}.database");

            if (! is_string($path) || $path === ':memory:' || str_contains($path, 'mode=memory') || is_file($path)) {
                continue;
            }

            touch($path);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::morphMap([
            'Content' => Content::class,
            'Category' => Category::class,
        ]);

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
