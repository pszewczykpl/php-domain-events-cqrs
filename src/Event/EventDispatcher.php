<?php

declare(strict_types=1);

namespace App\Event;

use Closure;

final class EventDispatcher
{
    /** @var array<string, list<Closure>> */
    private array $listeners = [];

    public function subscribe(string $eventName, callable $listener): void
    {
        $this->listeners[$eventName][] = Closure::fromCallable($listener);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function publish(string $eventName, array $payload): void
    {
        foreach ($this->listeners[$eventName] ?? [] as $listener) {
            $listener($payload);
        }
    }

    public function dispatch(DomainEventInterface $event): void
    {
        $this->publish($event->eventName(), $event->toPayload());
    }
}
