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
}
