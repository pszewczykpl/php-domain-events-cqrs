<?php

declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use App\Attribute\CommandHandler;
use App\Attribute\QueryHandler;
use App\Bus\CommandBus;
use App\Bus\HandlerNotFoundException;
use App\Bus\LoggingMiddleware;
use App\Bus\QueryBus;
use App\Event\DomainEventInterface;
use App\Event\EventDispatcher;
use App\Event\OutboxRelay;
use App\Event\SqliteOutboxStore;

final class PlaceOrderCommand
{
    public function __construct(
        public string $orderId,
        public int $amountCents,
    ) {
    }
}

final class GetOrderQuery
{
    public function __construct(
        public string $orderId,
    ) {
    }
}
