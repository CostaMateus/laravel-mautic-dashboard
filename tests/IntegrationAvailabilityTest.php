<?php

use CostaMateus\MauticDashboard\DashboardServiceProvider;
use CostaMateus\MauticDashboard\Integration\MauticApiAdapter;
use Orchestra\Testbench\TestCase;

final class IntegrationAvailabilityTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [ DashboardServiceProvider::class ];
    }

    public function test_demo_does_not_require_the_api(): void
    {
        config([ 'mautic-dashboard.enabled' => true ]);
        config([ 'mautic-dashboard.integration.enabled' => true ]);
        config([ 'mautic-dashboard.mode' => 'demo' ]);

        $adapter = $this->app->make(MauticApiAdapter::class);
        $this->assertFalse($adapter->available());
        $this->assertSame([], $adapter->connections());
    }

    public function test_disabled_integration_has_no_connections(): void
    {
        config([ 'mautic-dashboard.integration.enabled' => false ]);
        config([ 'mautic-dashboard.mode' => 'live' ]);

        $adapter = $this->app->make(MauticApiAdapter::class);
        $this->assertFalse($adapter->available());
        $this->assertSame([], $adapter->connections());
    }

    public function test_default_receiver_is_available_without_api(): void
    {
        $receiver = $this->app->make(\CostaMateus\MauticDashboard\Integration\Contracts\ObservationReceiverInterface::class);
        $this->assertInstanceOf(\CostaMateus\MauticDashboard\Integration\NullObservationReceiver::class, $receiver);
    }
}
