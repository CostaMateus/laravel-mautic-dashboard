<?php

use CostaMateus\Mautic\Contracts\HttpTransportInterface;
use CostaMateus\Mautic\Http\TransportOptions;
use CostaMateus\Mautic\MauticServiceProvider;
use CostaMateus\Mautic\Observability\Events\{OperationCompleted, TransportAttemptCompleted, AuthenticationCompleted};
use CostaMateus\MauticDashboard\DashboardServiceProvider;
use CostaMateus\MauticDashboard\Integration\Contracts\ObservationReceiverInterface;
use CostaMateus\MauticDashboard\Integration\MauticApiAdapter;
use GuzzleHttp\Psr7\Response;
use Orchestra\Testbench\TestCase;
use Psr\Http\Message\{RequestInterface, ResponseInterface};

final class ApiIntegrationTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return class_exists(MauticServiceProvider::class)
            ? [ MauticServiceProvider::class, DashboardServiceProvider::class ]
            : [ DashboardServiceProvider::class ];
    }

    protected function defineEnvironment($app): void
    {
        $app[ 'config' ]->set('mautic-dashboard.enabled', true);
        $app[ 'config' ]->set('mautic-dashboard.mode', 'live');
        $app[ 'config' ]->set('mautic-dashboard.environments', [ 'testing', 'local' ]);
        $app[ 'config' ]->set('mautic-dashboard.integration.enabled', true);
        $app[ 'config' ]->set('mautic.observability', [
            'enabled' => true,
            'observe_fakes' => true,
            'connections' => [ 'basic' => 'primary' ],
        ]);
        $app[ 'config' ]->set('mautic.connections.basic', [
            'version' => 'BasicAuth', 'baseUrl' => 'https://example.test',
            'username' => 'CANARY-user', 'password' => 'CANARY-password',
        ]);
    }

    public function test_live_receiver_accepts_real_events_and_discards_simulated_events(): void
    {
        if (!class_exists(MauticServiceProvider::class)) {
            if (getenv('MAUTIC_INTEGRATION_REQUIRED') === '1') {
                $this->fail('The pinned API must be installed for integration CI.');
            }
            $this->markTestSkipped('Standalone dashboard compatibility does not require the API.');
        }
        $transport = new class implements HttpTransportInterface {
            public int $calls = 0;
            public function send(RequestInterface $request, TransportOptions $options): ResponseInterface
            {
                $this->calls++;
                return new Response(200, [], '{"contact":{"id":123}}');
            }
        };
        $receiver = new class implements ObservationReceiverInterface {
            public array $events = [];
            public function receive(OperationCompleted|TransportAttemptCompleted|AuthenticationCompleted $event): void
            {
                $this->events[] = $event;
            }
        };
        $this->app->instance(HttpTransportInterface::class, $transport);
        $this->app->instance(ObservationReceiverInterface::class, $receiver);
        $adapter = $this->app->make(MauticApiAdapter::class);
        $this->assertTrue($adapter->available());
        $this->assertCount(1, $adapter->connections());
        $this->assertSame('primary', $adapter->connections()[ 0 ]->connectionId);
        $this->assertSame(0, $transport->calls);

        $manager = $this->app->make('mautic');
        $manager->requestOn('basic', 'GET', 'contacts/CANARY-id');
        $this->assertSame(1, $transport->calls);
        $this->assertCount(2, $receiver->events);
        $this->assertInstanceOf(OperationCompleted::class, $receiver->events[ 1 ]);
        $this->assertStringNotContainsString('CANARY', json_encode($receiver->events, JSON_THROW_ON_ERROR));

        $manager->fake([ 'GET contacts/123' => $manager->jsonResponse([ 'contact' => [ 'id' => 123 ] ]) ]);
        $manager->requestOn('basic', 'GET', 'contacts/123');
        $this->assertCount(2, $receiver->events);
        $this->assertSame(1, $transport->calls);
        config([ 'mautic-dashboard.mode' => 'demo' ]);
        $this->assertFalse($adapter->available());
        $this->assertSame([], $adapter->connections());
    }
}
