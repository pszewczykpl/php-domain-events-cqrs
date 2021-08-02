<?php

declare(strict_types=1);

namespace App\Event;

final class OutboxMessage
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        private int $id,
        private string $eventName,
        private string $aggregateId,
        private array $payload,
        private string $occurredAt,
        private ?string $publishedAt,
        private int $attempts,
        private ?string $lastError,
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getEventName(): string
    {
        return $this->eventName;
    }

    public function getAggregateId(): string
    {
        return $this->aggregateId;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPayload(): array
    {
        return $this->payload;
    }

    public function getOccurredAt(): string
    {
        return $this->occurredAt;
    }

    public function getPublishedAt(): ?string
    {
        return $this->publishedAt;
    }

    public function getAttempts(): int
    {
        return $this->attempts;
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }
}
