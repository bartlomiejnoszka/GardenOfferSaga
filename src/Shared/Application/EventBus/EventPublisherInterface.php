<?php

declare(strict_types=1);

namespace App\Shared\Application\EventBus;

use App\Shared\Domain\Event\IntegrationEvent;

interface EventPublisherInterface
{
    public function publish(IntegrationEvent $event): void;
}
