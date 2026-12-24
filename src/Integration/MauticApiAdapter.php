<?php

namespace CostaMateus\MauticDashboard\Integration;

use CostaMateus\Mautic\Observability\Contracts\ConnectionCatalogInterface;
use CostaMateus\Mautic\Observability\Contracts\ObservationObserverInterface;
use CostaMateus\Mautic\Observability\Events\{OperationCompleted, TransportAttemptCompleted, AuthenticationCompleted};
use CostaMateus\Mautic\Observability\ObserverDispatcher;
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
            && $this->compatible()
            && $this->app->bound(ConnectionCatalogInterface::class)
            && $this->app->bound(ObserverDispatcher::class);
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

    /** @internal */
    public function registerObserver(): void
    {
        if ($this->available()) {
            $this->app->make(ObserverDispatcher::class)->register(MauticObservationObserver::class);
        }
    }

    private function compatible(): bool
    {
        if (!interface_exists(ConnectionCatalogInterface::class)
            || !interface_exists(ObservationObserverInterface::class)
            || !class_exists(ObserverDispatcher::class)
            || !class_exists(OperationCompleted::class)
            || !class_exists(TransportAttemptCompleted::class)
            || !class_exists(AuthenticationCompleted::class)
            || !method_exists(ObserverDispatcher::class, 'register')) {
            return false;
        }

        try {
            $method = new \ReflectionMethod(ObservationObserverInterface::class, 'observe');
            $parameters = $method->getParameters();
            if (count($parameters) !== 1 || $method->isStatic()
                || (string) $method->getReturnType() !== 'void'
                || $parameters[ 0 ]->isPassedByReference() || $parameters[ 0 ]->isVariadic()) {
                return false;
            }

            $type = $parameters[ 0 ]->getType();
            if (!$type instanceof \ReflectionUnionType) {
                return false;
            }

            $actual = array_map(static fn (\ReflectionNamedType $part): string => $part->getName(), $type->getTypes());
            $expected = [ OperationCompleted::class, TransportAttemptCompleted::class, AuthenticationCompleted::class ];
            sort($actual);
            sort($expected);
            $catalog = new \ReflectionMethod(ConnectionCatalogInterface::class, 'connections');

            return $actual === $expected && $catalog->getNumberOfParameters() === 0
                && !$catalog->isStatic() && (string) $catalog->getReturnType() === 'array';
        } catch (\Throwable) {
            return false;
        }
    }
}
