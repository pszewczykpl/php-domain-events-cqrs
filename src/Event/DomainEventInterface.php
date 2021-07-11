<?php

declare(strict_types=1);

namespace App\Event;

interface DomainEventInterface
{
    public function eventName(): string;

    public function aggregateId(): string|int;

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array;
}
