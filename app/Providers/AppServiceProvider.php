<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::define('manage-hrd', fn (User $user): bool => $user->role === 'hrd');
        Gate::define('employee', function (User $user): bool {
            if ($user->role !== 'employee') {
                return false;
            }

            $terminatedOn = $user->employeeRecord?->terminated_on;

            return ! $terminatedOn || $terminatedOn->isFuture();
        });
    }
}
