<?php

use CostaMateus\MauticDashboard\DashboardServiceProvider;
use CostaMateus\MauticDashboard\EnsureDashboardAvailable;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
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
        $app[ 'config' ]->set('auth.guards.dashboard', [ 'driver' => 'session', 'provider' => 'users' ]);
    }

    private function bootDashboard(string $environment = 'local', array $options = []): void
    {
        $this->app[ 'env' ] = $environment;
        config([ 'mautic-dashboard.enabled' => true ]);

        foreach ($options as $key => $value) {
            config([ 'mautic-dashboard.'.$key => $value ]);
        }

        (new DashboardServiceProvider($this->app))->boot();
    }

    private function authorize(bool $manage = false, ?string $guard = null): void
    {
        Gate::define('viewMauticDashboard', static fn () => true);
        Gate::define('manageMauticDashboard', static fn () => $manage);
        $this->actingAs(new GenericUser([ 'id' => 1 ]), $guard);
    }

    public function test_disabled_defaults_and_publishable_config(): void
    {
        $this->assertFalse(Route::has('mautic-dashboard.demo'));
        $this->assertFalse(Route::has('mautic-dashboard.live'));
        $this->assertFalse(config('mautic-dashboard.enabled'));
        $this->assertSame([ 'local' ], config('mautic-dashboard.environments'));
        $this->assertSame('demo', config('mautic-dashboard.mode'));
        $this->assertContains(config_path('mautic-dashboard.php'), ServiceProvider::pathsToPublish(DashboardServiceProvider::class, 'mautic-dashboard-config'));
        $this->get('/mautic-dashboard')->assertNotFound();
    }

    public function test_demo_is_disabled_when_config_is_false(): void
    {
        $this->bootDashboard('local', [ 'enabled' => false ]);
        $this->get('/mautic-dashboard')->assertNotFound();
    }

    public function test_demo_is_local_only_even_when_production_is_allowed(): void
    {
        $this->bootDashboard('production', [ 'environments' => [ 'production' ] ]);
        $this->get('/mautic-dashboard')->assertNotFound();
    }

    public function test_live_requires_an_allowed_environment(): void
    {
        $this->bootDashboard('production', [ 'mode' => 'live' ]);
        $this->get('/mautic-dashboard')->assertNotFound();
    }

    public function test_invalid_mode_is_unavailable(): void
    {
        $this->bootDashboard('local', [ 'mode' => 'unknown' ]);
        $this->get('/mautic-dashboard')->assertNotFound();
    }

    public function test_invalid_path_is_unavailable(): void
    {
        $this->bootDashboard('local', [ 'path' => '{any}' ]);
        $this->get('/anything')->assertNotFound();
    }

    public function test_demo_requires_authentication_and_view_gate(): void
    {
        $this->bootDashboard();
        $route = Route::getRoutes()->match(Request::create('/mautic-dashboard'));
        $this->assertContains(EnsureDashboardAvailable::class, $route->middleware());
        $this->assertContains('web', $route->middleware());
        $this->assertContains('auth', $route->middleware());
        $this->assertContains('can:viewMauticDashboard', $route->middleware());
        $this->getJson('/mautic-dashboard')->assertUnauthorized();
    }

    public function test_undefined_view_gate_denies_access(): void
    {
        $this->bootDashboard();
        $this->actingAs(new GenericUser([ 'id' => 1 ]))
            ->get('/mautic-dashboard')->assertForbidden();
    }

    public function test_manage_gate_does_not_grant_view_access(): void
    {
        $this->bootDashboard();
        Gate::define('viewMauticDashboard', static fn () => false);
        Gate::define('manageMauticDashboard', static fn () => true);
        $this->actingAs(new GenericUser([ 'id' => 1 ]))
            ->get('/mautic-dashboard')->assertForbidden();
    }

    public function test_authorized_user_can_view_all_demo_screens_and_themes(): void
    {
        $this->bootDashboard();
        $this->authorize();
        $response = $this->get('/mautic-dashboard')->assertOk()->assertSee('Simulated data');
        foreach ([ 'Overview', 'Connections', 'Requests', 'Authentication', 'Errors', 'Diagnostics', 'lmd-theme' ] as $label) {
            $response->assertSee($label);
        }
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_live_in_production_never_contains_demo_data(): void
    {
        $this->bootDashboard('production', [ 'mode' => 'live', 'environments' => [ 'production' ] ]);
        $this->getJson('/mautic-dashboard')->assertUnauthorized();
        $this->authorize();
        $response = $this->get('/mautic-dashboard')
            ->assertOk()
            ->assertSee('Live mode')
            ->assertSee('Read-only access')
            ->assertSee('No telemetry available')
            ->assertDontSee('Simulated data')
            ->assertDontSee('marketing.example.test')
            ->assertDontSee('Demo User');
        foreach ([ 'Overview', 'Connections', 'Requests', 'Authentication', 'Errors', 'Diagnostics', 'lmd-theme' ] as $label) {
            $response->assertSee($label);
        }
        $this->post('/mautic-dashboard')->assertStatus(405);
    }

    public function test_live_management_gate_is_separate(): void
    {
        $this->bootDashboard('production', [ 'mode' => 'live', 'environments' => [ 'production' ] ]);
        $this->authorize(true);
        $this->get('/mautic-dashboard')->assertOk()->assertSee('Management permission granted');
    }

    public function test_custom_domain_path_guard_and_additional_middleware(): void
    {
        $this->bootDashboard('local', [
            'domain' => 'dashboard.example.test',
            'path' => 'admin/mautic',
            'guard' => 'dashboard',
            'middleware' => [ 'throttle:60,1' ],
        ]);
        $route = Route::getRoutes()->match(Request::create('http://dashboard.example.test/admin/mautic'));
        $this->assertContains('auth:dashboard', $route->middleware());
        $this->assertContains('can:viewMauticDashboard', $route->middleware());
        $this->assertContains('throttle:60,1', $route->middleware());

        $this->authorize(false, 'web');
        $this->getJson('http://dashboard.example.test/admin/mautic')->assertUnauthorized();
        $this->authorize(false, 'dashboard');
        $this->get('http://dashboard.example.test/admin/mautic')->assertOk();
        $this->get('http://wrong.example.test/admin/mautic')->assertNotFound();
        $this->get('/mautic-dashboard')->assertNotFound();
    }

    public function test_compiled_route_rechecks_enabled_environment_and_mode(): void
    {
        $this->bootDashboard();
        $this->app[ 'router' ]->setCompiledRoutes(Route::getRoutes()->compile());
        $this->authorize();
        $this->get('/mautic-dashboard')->assertOk();
        config([ 'mautic-dashboard.enabled' => false ]);
        $this->get('/mautic-dashboard')->assertNotFound();
        config([ 'mautic-dashboard.enabled' => true ]);
        $this->app[ 'env' ] = 'production';
        $this->get('/mautic-dashboard')->assertNotFound();
        $this->app[ 'env' ] = 'local';
        config([ 'mautic-dashboard.mode' => 'wrong' ]);
        $this->get('/mautic-dashboard')->assertNotFound();
    }

    public function test_compiled_route_rejects_stale_guard_configuration(): void
    {
        $this->bootDashboard();
        $this->app[ 'router' ]->setCompiledRoutes(Route::getRoutes()->compile());
        $this->authorize();
        config([ 'mautic-dashboard.guard' => 'dashboard' ]);
        $this->get('/mautic-dashboard')->assertNotFound();
    }
}
