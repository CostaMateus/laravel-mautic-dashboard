<?php

namespace CostaMateus\MauticDashboard;

use Illuminate\Contracts\Foundation\Application;

final class DashboardConfiguration
{
    public static function available(Application $app): bool
    {
        $environments = config('mautic-dashboard.environments');
        $mode = config('mautic-dashboard.mode');

        return config('mautic-dashboard.enabled') === true
            && is_array($environments)
            && in_array($app->environment(), $environments, true)
            && ($mode === 'live' || ($mode === 'demo' && $app->environment('local')))
            && self::validRouting();
    }

    public static function path(): string
    {
        return trim(config('mautic-dashboard.path'), '/');
    }

    public static function authMiddleware(): string
    {
        $guard = config('mautic-dashboard.guard');

        return $guard === null ? 'auth' : 'auth:'.$guard;
    }

    public static function middleware(): array
    {
        return array_values(array_unique([
            EnsureDashboardAvailable::class,
            'web',
            self::authMiddleware(),
            'can:viewMauticDashboard',
            ...config('mautic-dashboard.middleware'),
        ]));
    }

    private static function validRouting(): bool
    {
        $path = config('mautic-dashboard.path');
        $domain = config('mautic-dashboard.domain');
        $guard = config('mautic-dashboard.guard');
        $additional = config('mautic-dashboard.middleware');

        if (! is_string($path) || ! preg_match('~^[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*$~D', trim($path, '/'))) {
            return false;
        }

        if ($domain !== null && (! is_string($domain) || ! filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME))) {
            return false;
        }

        if ($guard !== null && (! is_string($guard) || $guard === '' || ! array_key_exists($guard, config('auth.guards', [])))) {
            return false;
        }

        if (! is_array($additional) || ! array_is_list($additional)) {
            return false;
        }

        foreach ($additional as $middleware) {
            if (! is_string($middleware) || trim($middleware) === '') {
                return false;
            }
        }

        return true;
    }
}
