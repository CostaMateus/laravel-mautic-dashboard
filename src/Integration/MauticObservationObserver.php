<?php

namespace CostaMateus\MauticDashboard\Integration;

use CostaMateus\Mautic\Observability\Events\{OperationCompleted, TransportAttemptCompleted, AuthenticationCompleted};
use CostaMateus\Mautic\Observability\Contracts\ObservationObserverInterface;
use CostaMateus\Mautic\Observability\Enums\Source;
use CostaMateus\MauticDashboard\Integration\Contracts\ObservationReceiverInterface;

final class MauticObservationObserver implements ObservationObserverInterface
{
    public function __construct(
        private MauticApiAdapter $adapter,
        private ObservationReceiverInterface $receiver,
    ) {
    }

    public function observe(OperationCompleted|TransportAttemptCompleted|AuthenticationCompleted $event): void
    {
        if ($this->adapter->available() && $event->schemaVersion === 1 && $event->source === Source::Real) {
            $this->receiver->receive($event);
        }
    }
}
