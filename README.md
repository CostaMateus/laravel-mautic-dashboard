# Laravel Mautic Dashboard

An optional monitoring dashboard for [Laravel Mautic API](https://github.com/CostaMateus/laravel-mautic-api).

**Demo mode uses simulated data.** You can inspect requests, filter failures, explore authentication events and export sample diagnostics without a Mautic server. The demo does not collect application traffic, issue tokens or contact Mautic.

## Explore the demo

| Screen | What you can do |
| --- | --- |
| Overview | Compare traffic, response times and success rates by connection and time range. |
| Connections | Inspect sample servers and simulate a connection test. |
| Requests | Search by endpoint or request ID and filter by method or outcome. |
| Authentication | Inspect token events and simulate reauthorization. |
| Errors | Review failures grouped by connection and HTTP status. |
| Diagnostics | Run simulated checks and export the results as JSON. |

## Installation

The package targets Laravel 12 and 13. Use PHP 8.2 or later for Laravel 12 and PHP 8.3 or later for Laravel 13. The compatibility workflow covers PHP 8.2–8.5 on supported Laravel versions and treats PHP 8.6 as experimental.

Clone this repository alongside your Laravel app. From the application root, run:

```sh
composer config repositories.mautic-dashboard path ../laravel-mautic-dashboard
composer require costamateus/laravel-mautic-dashboard:@dev
php artisan vendor:publish --tag=mautic-dashboard-config
```

The package is disabled by default. It uses the host application's authentication, session and authorization mechanisms. Define the two independent gates in your application's service provider using existing authorization policies. For example, adapt the following ability names to your application's own policies:

```php
use Illuminate\Support\Facades\Gate;

Gate::define('viewMauticDashboard', fn ($user) => $user->can('viewMonitoring'));
Gate::define('manageMauticDashboard', fn ($user) => $user->can('manageMonitoring'));
```

An undefined or denied view gate prevents access. An undefined or denied management gate grants no management permission. Management permission alone never grants view access. Neither gate is automatically granted by this package.

## Configuration

The published `config/mautic-dashboard.php` supports these settings:

| Key | Default | Purpose |
| --- | --- | --- |
| `enabled` | `false` | Explicit opt-in. |
| `environments` | `['local']` | Exact allowed application environments. |
| `mode` | `demo` | Either `demo` or `live`; demo is always local-only. |
| `domain` | `null` | Optional fixed hostname without a scheme or path. |
| `path` | `mautic-dashboard` | Fixed route path (no dynamic parameters). |
| `guard` | `null` | Use the default guard or a named host authentication guard. |
| `middleware` | `[]` | Additional route middleware, not a replacement for mandatory protection. |

Mandatory middleware includes availability checks, `web`, `auth` (or the named guard) and `can:viewMauticDashboard`. Additional middleware is appended. Unauthenticated users follow the host's login behavior (401 for JSON requests); authenticated users lacking the view ability receive 403. Unavailable or invalid configuration returns 404.

### Local demo

In the local application's `.env`:

```dotenv
MAUTIC_DASHBOARD_ENABLED=true
MAUTIC_DASHBOARD_MODE=demo
```

Sign in as an authorized user and open **/mautic-dashboard**. The demo remains entirely simulated, including its local-only reauthorization, tests and diagnostic export. It never connects to Mautic.

### Live mode

For a deployment, edit the published configuration to explicitly allow the intended environment (for example, `['production']`). Set:

```dotenv
MAUTIC_DASHBOARD_ENABLED=true
MAUTIC_DASHBOARD_MODE=live
MAUTIC_DASHBOARD_DOMAIN=monitoring.example.com
MAUTIC_DASHBOARD_PATH=admin/mautic
MAUTIC_DASHBOARD_GUARD=web
```

Live mode currently provides six empty monitoring screens, not simulated data or fabricated metrics. Telemetry integration and administrative endpoints are not implemented yet. Future administrative endpoints must independently enforce both the view and the management gates on the server; the management indicator is not an authorization boundary. No requests, credentials, tokens, payloads, or telemetry are collected or persisted by this stage.

### Deployment caches

After changing settings, rebuild configuration and route caches on the **target environment**:

```sh
php artisan config:clear
php artisan route:clear
php artisan config:cache
php artisan route:cache
```

Availability is checked for every request, including cached routes. An old route is rejected if its path, domain, guard or middleware no longer matches the loaded configuration. Enablement changes that add routes still require rebuilding the route cache. Changes to environment variables require rebuilding the configuration cache. Do not ship caches built for a different deployment.

## Run the package tests

From the package root, run:

```sh
composer install
composer validate --strict
composer test
composer format:check
composer audit
```

Use `composer format:preview` to inspect proposed array formatting changes and `composer format` to apply BracketSmith formatting.

The Testbench suite covers configuration publication, disabled and invalid settings, environment restrictions, authentication and independent gates, custom routing and middleware, compiled route security, and the separation of demo and live views. Live telemetry and retention remain out of scope.

## Assets

The demo embeds Inter. The font copyright notice and SIL Open Font License are included in the view.

## License

This package is licensed under the [MIT License](LICENSE). The embedded Inter font remains subject to its own license.

## Optional Mautic API integration

The dashboard remains independent of the API in demo mode; installing the API is optional. For live integration, install a compatible API revision providing the version 1 observation contracts, enable API observability with explicitly approved connection aliases, and configure the dashboard:

```php
// config/mautic-dashboard.php
'enabled' => true,
'environments' => ['production'],
'mode' => 'live',
'integration' => [
    'enabled' => true,
],
```

Existing dashboard authentication, authorization, routing and environment restrictions still apply. The adapter discovers configured connections through the API's public safe catalog only. A configured connection does not imply connectivity or authorization. Missing or incompatible API contracts disable integration without substituting demo data.

Implement `CostaMateus\MauticDashboard\Integration\Contracts\ObservationReceiverInterface` and bind it in your Laravel application container to consume real, version 1 events immediately:

```php
$app->singleton(
    \CostaMateus\MauticDashboard\Integration\Contracts\ObservationReceiverInterface::class,
    MyObservationReceiver::class,
);
```

The default receiver discards events. Demo mode, disabled integration, and simulated API events do not reach live receivers. Consumers receive the API's sanitized, immutable DTOs, never raw credentials, endpoints, request bodies or exception details. Delivery is synchronous and best-effort; consumers must be fast and non-blocking.

This stage does not persist events, aggregate metrics, display historical telemetry, check connectivity, renew tokens on a schedule, or perform administrative operations. No permanent development dependency is added to Composer. Integration CI installs a specifically pinned API commit in its temporary workspace, in addition to the standalone dashboard matrix.
