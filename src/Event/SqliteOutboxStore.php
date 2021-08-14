<?php

declare(strict_types=1);

namespace App\Event;

use PDO;

final class SqliteOutboxStore
{
    public function __construct(
        private PDO $pdo,
    ) {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function initSchema(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS outbox_events (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                event_name TEXT NOT NULL,
                aggregate_id TEXT NOT NULL,
                payload TEXT NOT NULL,
                occurred_at TEXT NOT NULL,
                published_at TEXT NULL,
                attempts INTEGER NOT NULL DEFAULT 0,
                last_error TEXT NULL
            )'
        );
    }

    public function append(DomainEventInterface $event, ?string $occurredAt = null): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO outbox_events (event_name, aggregate_id, payload, occurred_at)
             VALUES (:event_name, :aggregate_id, :payload, :occurred_at)'
        );
        $stmt->execute([
            ':event_name' => $event->eventName(),
            ':aggregate_id' => (string) $event->aggregateId(),
            ':payload' => json_encode($event->toPayload(), JSON_THROW_ON_ERROR),
            ':occurred_at' => $occurredAt ?? gmdate('c'),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return list<OutboxMessage>
     */
    public function fetchUnpublished(int $limit = 50): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, event_name, aggregate_id, payload, occurred_at, published_at, attempts, last_error
             FROM outbox_events
             WHERE published_at IS NULL
             ORDER BY id ASC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $messages = [];
        foreach ($rows as $row) {
            /** @var array<string, mixed> $decoded */
            $decoded = json_decode((string) $row['payload'], true, 512, JSON_THROW_ON_ERROR);
            $messages[] = new OutboxMessage(
                id: (int) $row['id'],
                eventName: (string) $row['event_name'],
                aggregateId: (string) $row['aggregate_id'],
                payload: $decoded,
                occurredAt: (string) $row['occurred_at'],
                publishedAt: $row['published_at'] !== null ? (string) $row['published_at'] : null,
                attempts: (int) $row['attempts'],
                lastError: $row['last_error'] !== null ? (string) $row['last_error'] : null,
            );
        }

        return $messages;
    }

    public function markPublished(int $id, ?string $publishedAt = null): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE outbox_events
             SET published_at = :published_at, attempts = attempts + 1, last_error = NULL
             WHERE id = :id'
        );
        $stmt->execute([
            ':published_at' => $publishedAt ?? gmdate('c'),
            ':id' => $id,
        ]);
    }

    public function recordFailure(int $id, string $error): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE outbox_events
             SET attempts = attempts + 1, last_error = :error
             WHERE id = :id'
        );
        $stmt->execute([
            ':error' => $error,
            ':id' => $id,
        ]);
    }
}
