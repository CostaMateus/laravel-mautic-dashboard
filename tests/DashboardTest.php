<?php

use CostaMateus\MauticDashboard\DashboardServiceProvider;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase;

final class DashboardTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [ DashboardServiceProvider::class ];
    }

    protected function defineEnvironment($app): void
    {
        $app[ 'config' ]->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app[ 'config' ]->set('session.driver', 'array');
    }

    private function bootDemo(string $environment = 'local', bool $enabled = true): void
    {
        $this->app[ 'env' ] = $environment;
        config([ 'mautic-dashboard.enabled' => $enabled ]);
        (new DashboardServiceProvider($this->app))->boot();
    }

    public function test_route_is_absent_by_default(): void
    {
        $this->assertFalse(Route::has('mautic-dashboard.demo'));
        $this->assertFalse(config('mautic-dashboard.enabled'));
    }

    public function test_local_demo_is_disabled_when_config_is_false(): void
    {
        $this->bootDemo('local', false);
        $this->assertFalse(Route::has('mautic-dashboard.demo'));
    }

    public function test_demo_is_unavailable_in_production(): void
    {
        $this->bootDemo('production');
        $this->assertFalse(Route::has('mautic-dashboard.demo'));
    }

    public function test_local_demo_requires_authorization(): void
    {
        $this->bootDemo();
        $route = Route::getRoutes()->match(Illuminate\Http\Request::create('/mautic-dashboard'));
        $this->assertContains('auth', $route->middleware());
        $this->assertContains('can:viewMauticDashboard', $route->middleware());
        $this->getJson('/mautic-dashboard')->assertUnauthorized();
    }

    public function test_authenticated_user_without_permission_is_denied(): void
    {
        $this->bootDemo();
        Gate::define('viewMauticDashboard', static fn () => false);
        $this->actingAs(new GenericUser([ 'id' => 1 ]))
            ->get('/mautic-dashboard')
            ->assertForbidden();
    }

    public function test_authorized_user_can_view_the_demo(): void
    {
        $this->bootDemo();
        Gate::define('viewMauticDashboard', static fn () => true);
        $this->actingAs(new GenericUser([ 'id' => 1 ]))
            ->get('/mautic-dashboard')
            ->assertOk()
            ->assertSee('Simulated data');
    }
}
