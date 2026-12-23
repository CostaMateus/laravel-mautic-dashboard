<?php

namespace CostaMateus\MauticDashboard;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureDashboardAvailable
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(DashboardConfiguration::available(app()), 404);

        // Cached routes must never silently retain stale security or routing settings.
        $route = $request->route();
        abort_unless(
            $route->uri() === DashboardConfiguration::path()
            && $route->getDomain() === config('mautic-dashboard.domain')
            && $route->middleware() === DashboardConfiguration::middleware(),
            404
        );

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
