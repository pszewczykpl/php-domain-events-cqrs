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

final class OrderPlacedEvent implements DomainEventInterface
{
    public function __construct(
        private string $orderId,
        private int $amountCents,
    ) {
    }

    public function eventName(): string
    {
        return 'order.placed';
    }

    public function aggregateId(): string|int
    {
        return $this->orderId;
    }

    public function toPayload(): array
    {
        return ['order_id' => $this->orderId, 'amount_cents' => $this->amountCents];
    }
}

final class OrderModuleHandlers
{
    /** @var array<string, int> */
    private array $orders = [];

    public function __construct(
        private SqliteOutboxStore $outbox,
    ) {
    }

    #[CommandHandler]
    public function onPlaceOrder(PlaceOrderCommand $cmd): string
    {
        $this->orders[$cmd->orderId] = $cmd->amountCents;
        $this->outbox->append(new OrderPlacedEvent($cmd->orderId, $cmd->amountCents));
        return $cmd->orderId;
    }

    #[QueryHandler]
    public function onGetOrder(GetOrderQuery $query): ?int
    {
        return $this->orders[$query->orderId] ?? null;
    }
}

$passed = 0;
$failed = 0;

function test(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "[PASS] {$name}\n";
    } catch (Throwable $e) {
        $failed++;
        echo "[FAIL] {$name}: {$e->getMessage()}\n";
    }
}

function assertSame(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        $prefix = $msg !== '' ? $msg . ': ' : '';
        throw new RuntimeException($prefix . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

function assertThrows(string $expectedClass, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if (!$e instanceof $expectedClass) {
            throw new RuntimeException("Expected {$expectedClass}, got " . $e::class);
        }
        return;
    }
    throw new RuntimeException("Expected exception {$expectedClass}, none thrown");
}
