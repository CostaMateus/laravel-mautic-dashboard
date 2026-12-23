<?php

use CostaMateus\MauticDashboard\DashboardServiceProvider;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase;

final class DashboardTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [DashboardServiceProvider::class];
    }

    public function test_route_is_absent_by_default(): void
    {
        $this->assertFalse(Route::has('mautic-dashboard.demo'));
    }

    public function test_local_demo_requires_authorization(): void
    {
        $this->app['env'] = 'local';
        config(['mautic-dashboard.enabled' => true]);
        (new DashboardServiceProvider($this->app))->boot();
        $route = Route::getRoutes()->match(Illuminate\Http\Request::create('/mautic-dashboard'));
        $this->assertContains('auth', $route->middleware());
        $this->assertContains('can:viewMauticDashboard', $route->middleware());
        $this->assertStringContainsString('Simulated data', view('mautic-dashboard::demo')->render());
    }
}
