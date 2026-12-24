<?php

namespace CostaMateus\MauticDashboard\Integration;

use CostaMateus\Mautic\Observability\Contracts\ConnectionCatalogInterface;
use CostaMateus\Mautic\Observability\Data\ConnectionDescriptor;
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
            $connections = $this->app->make(ConnectionCatalogInterface::class)->connections();
            return array_values(array_filter($connections, static fn ($descriptor) => $descriptor instanceof ConnectionDescriptor));
        } catch (\Throwable) {
            return [];
        }
    }

    /** @internal */
    public function registerObserver(): void
    {
        try {
            if ($this->available()) {
                $this->app->make(ObserverDispatcher::class)->register(MauticObservationObserver::class);
            }
        } catch (\Throwable) {
            // Optional integration must not interrupt dashboard boot.
        }
    }

    private function compatible(): bool
    {
        try {
            if (!interface_exists(ConnectionCatalogInterface::class)
            || !interface_exists(ObservationObserverInterface::class)
            || !class_exists(ObserverDispatcher::class)
            || !class_exists(OperationCompleted::class)
            || !class_exists(TransportAttemptCompleted::class)
            || !class_exists(AuthenticationCompleted::class)
                || !class_exists(ConnectionDescriptor::class)
                || !enum_exists(\CostaMateus\Mautic\Observability\Enums\Source::class)
                || !method_exists(ObserverDispatcher::class, 'register')) {
                return false;
            }

            $register = new \ReflectionMethod(ObserverDispatcher::class, 'register');
            $registrationParameters = $register->getParameters();
            if (!$register->isPublic() || $register->isStatic()
                || count($registrationParameters) !== 1
                || (string) $registrationParameters[ 0 ]->getType() !== 'string'
                || $registrationParameters[ 0 ]->isPassedByReference()
                || $registrationParameters[ 0 ]->isVariadic()
                || (string) $register->getReturnType() !== 'void') {
                return false;
            }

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
