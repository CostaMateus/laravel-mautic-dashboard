<?php

namespace CostaMateus\MauticDashboard;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

final class DashboardController
{
    public function __invoke(): Response
    {
        // Never fall back to simulated data in live mode.
        if (config('mautic-dashboard.mode') === 'demo') {
            return response()->view('mautic-dashboard::demo');
        }

        return response()->view('mautic-dashboard::live', [
            'canManage' => Gate::allows('manageMauticDashboard'),
        ]);
    }
}
