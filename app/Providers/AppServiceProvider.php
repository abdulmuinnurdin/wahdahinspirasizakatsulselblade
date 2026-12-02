<?php

namespace App\Providers;

use App\Models\Amil\Amil;
use App\Policies\Amil\AmilPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;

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
        Model::preventLazyLoading(! $this->app->isProduction());

        // Policy nested per folder model (msd-laravel-folder) tidak ter-auto-discover,
        // daftarkan manual (msd-laravel-authorization §3).
        Gate::policy(Amil::class, AmilPolicy::class);

        Gate::define('viewLogViewer', function ($user) {
            return in_array($user->email, [
                'abdulmuinnudin@gmail.com',
            ]);
        });
    }
}
