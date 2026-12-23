<?php

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

final class DashboardCacheTest extends TestCase
{
    public function test_real_config_and_route_cache_artifacts(): void
    {
        $path = sys_get_temp_dir().'/mautic-dashboard-'.bin2hex(random_bytes(8));
        $files = new Filesystem();

        try {
            foreach ([
                'bootstrap/cache',
                'config',
                'storage/framework/views',
                'storage/framework/cache',
                'storage/framework/sessions',
                'storage/logs',
            ] as $directory) {
                $files->makeDirectory($path.'/'.$directory, 0755, true);
            }

            $files->put($path.'/bootstrap/app.php', <<<'BOOTSTRAP'
<?php
return Illuminate\Foundation\Application::configure(basePath: dirname(__DIR__))
    ->withProviders([ CostaMateus\MauticDashboard\DashboardServiceProvider::class ])
    ->withRouting(using: static function (): void {})
    ->create();
BOOTSTRAP
            );
            $files->put($path.'/config/app.php', <<<'CONFIG'
<?php
return [ 'env' => 'production', 'key' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=' ];
CONFIG
            );
            $files->put($path.'/config/mautic-dashboard.php', <<<'CONFIG'
<?php
return [
    'enabled' => true,
    'environments' => [ 'production' ],
    'mode' => 'live',
    'domain' => 'dashboard.example.test',
    'path' => 'admin/mautic',
    'guard' => 'web',
    'middleware' => [],
];
CONFIG
            );
            $files->put($path.'/check.php', <<<'CHECK'
<?php
require $argv[1];

$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

if ($argv[2] === 'build') {
    if ($kernel->call('config:cache') !== 0 || $kernel->call('route:cache') !== 0) {
        throw new RuntimeException('Unable to generate caches: '.$kernel->output());
    }
    exit(0);
}

if (! $app->configurationIsCached() || ! $app->routesAreCached()) {
    throw new RuntimeException('Expected actual cached configuration and routes.');
}
if (! config('mautic-dashboard.enabled') || config('mautic-dashboard.mode') !== 'live') {
    throw new RuntimeException('Incorrect cached dashboard configuration.');
}
$router = $app->make('router');
$request = Illuminate\Http\Request::create('http://dashboard.example.test/admin/mautic');
$route = $router->getRoutes()->match($request);
if ($route->getName() !== 'mautic-dashboard.live') {
    throw new RuntimeException('Incorrect cached route.');
}
if (! in_array('can:viewMauticDashboard', $route->middleware(), true)) {
    throw new RuntimeException('Cached route lacks view authorization.');
}
$request->setRouteResolver(static fn () => $route);
$middleware = $app->make(CostaMateus\MauticDashboard\EnsureDashboardAvailable::class);
$middleware->handle($request, static fn () => new Symfony\Component\HttpFoundation\Response('ok'));
config([ 'mautic-dashboard.enabled' => false ]);
try {
    $middleware->handle($request, static fn () => new Symfony\Component\HttpFoundation\Response('unexpected'));
    throw new RuntimeException('Disabled cached route was not blocked.');
} catch (Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
    echo "Cache security passed\n";
}
CHECK
            );

            $autoload = dirname(__DIR__).'/vendor/autoload.php';
            foreach ([ 'build', 'verify' ] as $action) {
                $process = new Process([ PHP_BINARY, $path.'/check.php', $autoload, $action ], $path, [
                    'APP_ENV' => 'production',
                    'APP_CONFIG_CACHE' => $path.'/bootstrap/cache/config.php',
                    'APP_ROUTES_CACHE' => $path.'/bootstrap/cache/routes-v7.php',
                ]);
                $process->run();
                $this->assertSame(0, $process->getExitCode(), $process->getOutput().$process->getErrorOutput());
            }
            $this->assertStringContainsString('Cache security passed', $process->getOutput());
        } finally {
            $files->deleteDirectory($path);
        }
    }
}
