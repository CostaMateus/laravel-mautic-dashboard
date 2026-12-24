<?php

namespace CostaMateus\MauticDashboard;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class DashboardServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/mautic-dashboard.php', 'mautic-dashboard');
        $this->app->singleton(Integration\MauticApiAdapter::class);
        $this->app->singletonIf(Integration\Contracts\ObservationReceiverInterface::class, Integration\NullObservationReceiver::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/mautic-dashboard.php' => config_path('mautic-dashboard.php'),
        ], 'mautic-dashboard-config');

        $this->app->make(Integration\MauticApiAdapter::class)->registerObserver();

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'mautic-dashboard');

        if ($this->app->routesAreCached() || ! DashboardConfiguration::available($this->app)) {
            return;
        }

        $router = Route::middleware(DashboardConfiguration::middleware());

        if (config('mautic-dashboard.domain') !== null) {
            $router->domain(config('mautic-dashboard.domain'));
        }

        $router->group(static function (): void {
            Route::get(DashboardConfiguration::path(), DashboardController::class)
                ->name(config('mautic-dashboard.mode') === 'demo' ? 'mautic-dashboard.demo' : 'mautic-dashboard.live');
        });
    }
}
