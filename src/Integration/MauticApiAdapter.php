<?php

namespace CostaMateus\MauticDashboard\Integration;

use CostaMateus\Mautic\Observability\Contracts\ConnectionCatalogInterface;
use CostaMateus\Mautic\Observability\Contracts\ObservationObserverInterface;
use CostaMateus\MauticDashboard\DashboardConfiguration;
use Illuminate\Contracts\Foundation\Application;

final class MauticApiAdapter
{
    public function __construct(private Application $app)
    {
    }

    public function available(): bool
    {
        return config('mautic-dashboard.integration.enabled') === true
            && config('mautic-dashboard.mode') === 'live'
            && DashboardConfiguration::available($this->app)
            && config('mautic.observability.enabled') === true
            && interface_exists(ConnectionCatalogInterface::class)
            && interface_exists(ObservationObserverInterface::class)
            && $this->app->bound(ConnectionCatalogInterface::class);
    }

    /** @return list<\CostaMateus\Mautic\Observability\Data\ConnectionDescriptor> */
    public function connections(): array
    {
        if (!$this->available()) {
            return [];
        }

        try {
            return $this->app->make(ConnectionCatalogInterface::class)->connections();
        } catch (\Throwable) {
            return [];
        }
    }
}
