<?php

namespace CostaMateus\MauticDashboard;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class DashboardServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/mautic-dashboard.php', 'mautic-dashboard');
    }

    public function boot(): void
    {
        if (! $this->app->environment('local') || config('mautic-dashboard.enabled') !== true) {
            return;
        }

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'mautic-dashboard');

        if (! $this->app->routesAreCached()) {
            Route::view('/mautic-dashboard', 'mautic-dashboard::demo')
                ->middleware([ 'web', 'auth', 'can:viewMauticDashboard' ])
                ->name('mautic-dashboard.demo');
        }
    }
}
