<?php

declare(strict_types=1);

namespace App\Event;

use Throwable;

final class OutboxRelay
{
    public function __construct(
        private SqliteOutboxStore $store,
        private EventDispatcher $dispatcher,
    ) {
    }

    /**
     * @return array{published: int, failed: int}
     */
    public function relayBatch(int $limit = 50): array
    {
        $published = 0;
        $failed = 0;

        foreach ($this->store->fetchUnpublished($limit) as $message) {
            try {
                $this->dispatcher->publish($message->getEventName(), $message->getPayload());
                $this->store->markPublished($message->getId());
                $published++;
            } catch (Throwable $e) {
                $this->store->recordFailure($message->getId(), $e->getMessage());
                $failed++;
            }
        }

        return ['published' => $published, 'failed' => $failed];
    }
}
