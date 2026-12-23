# Laravel Mautic Dashboard

A local preview of a monitoring dashboard for [Laravel Mautic API](https://github.com/CostaMateus/laravel-mautic-api).

**This prototype uses simulated data.** You can inspect requests, filter failures, explore authentication events and export sample diagnostics without a Mautic server. The demo does not collect application traffic, issue tokens or contact Mautic.

## Explore the demo

| Screen | What you can do |
| --- | --- |
| Overview | Compare traffic, response times and success rates by connection and time range. |
| Connections | Inspect sample servers and simulate a connection test. |
| Requests | Search by endpoint or request ID and filter by method or outcome. |
| Authentication | Inspect token events and simulate reauthorization. |
| Errors | Review failures grouped by connection and HTTP status. |
| Diagnostics | Run simulated checks and export the results as JSON. |

## Try it in a local Laravel app

The package targets Laravel 12 and 13. Use PHP 8.2 or later for Laravel 12 and PHP 8.3 or later for Laravel 13. The compatibility workflow covers PHP 8.2–8.5 on supported Laravel versions and treats PHP 8.6 as experimental.

Clone this repository alongside your Laravel app. From the application root, run:

```sh
composer config repositories.mautic-dashboard path ../laravel-mautic-dashboard
composer require --dev costamateus/laravel-mautic-dashboard:@dev
```

In the local application's `.env`, set:

```dotenv
MAUTIC_DASHBOARD_ENABLED=true
```

Define the `viewMauticDashboard` gate in your application's service provider using your existing administrator policy. The route requires the `local` environment, an authenticated user and a successful gate check. It is disabled by default.

Clear local configuration and route caches after changing the settings. Sign in as an authorized user and open **/mautic-dashboard**. Keep local route caches out of production deployments.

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

The Testbench suite covers default configuration, local-only registration, unauthenticated and unauthorized access, and successful rendering for an authorized user. Live telemetry remains out of scope for this preview.

## Assets

The demo embeds Inter. The font copyright notice and SIL Open Font License are included in the view.

## License

This package is licensed under the [MIT License](LICENSE). The embedded Inter font remains subject to its own license.
