<?php

namespace CostaMateus\MauticDashboard\Integration\Contracts;

use CostaMateus\Mautic\Observability\Events\{OperationCompleted, TransportAttemptCompleted, AuthenticationCompleted};

interface ObservationReceiverInterface
{
    public function receive(OperationCompleted|TransportAttemptCompleted|AuthenticationCompleted $event): void;
}
