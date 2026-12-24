<?php

namespace CostaMateus\MauticDashboard\Integration;

use CostaMateus\Mautic\Observability\Events\{OperationCompleted, TransportAttemptCompleted, AuthenticationCompleted};
use CostaMateus\MauticDashboard\Integration\Contracts\ObservationReceiverInterface;

final class NullObservationReceiver implements ObservationReceiverInterface
{
    public function receive(OperationCompleted|TransportAttemptCompleted|AuthenticationCompleted $event): void
    {
        // Stage 3 deliberately does not store or aggregate observations.
    }
}
