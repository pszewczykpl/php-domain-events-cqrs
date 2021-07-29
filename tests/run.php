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

test('CommandBus & QueryBus route attribute handlers through middleware', function (): void {
    $pdo = new PDO('sqlite::memory:');
    $outbox = new SqliteOutboxStore($pdo);
    $outbox->initSchema();

    $logger = new LoggingMiddleware();
    $commands = new CommandBus([$logger]);
    $queries = new QueryBus([$logger]);
    $handlers = new OrderModuleHandlers($outbox);

    $commands->register($handlers);
    $queries->register($handlers);

    $id = $commands->dispatch(new PlaceOrderCommand('ord-1', 4900));
    assertSame('ord-1', $id);
    assertSame(4900, $queries->ask(new GetOrderQuery('ord-1')));
    assertSame(2, count($logger->getEntries()));
    assertSame('ok', $logger->getEntries()[0]['status']);
});

test('Buses reject duplicate handlers and missing handlers', function (): void {
    $pdo = new PDO('sqlite::memory:');
    $outbox = new SqliteOutboxStore($pdo);
    $outbox->initSchema();

    $commands = new CommandBus();
    $handlers = new OrderModuleHandlers($outbox);
    $commands->register($handlers);

    assertThrows(LogicException::class, fn () => $commands->register($handlers));
    assertThrows(HandlerNotFoundException::class, fn () => $commands->dispatch(new stdClass()));
});

test('OutboxRelay publishes pending SQLite events and tracks listener failures', function (): void {
    $pdo = new PDO('sqlite::memory:');
    $outbox = new SqliteOutboxStore($pdo);
    $outbox->initSchema();

    $outbox->append(new OrderPlacedEvent('ord-10', 1200));
    $outbox->append(new OrderPlacedEvent('ord-11', 2500));

    $received = [];
    $dispatcher = new EventDispatcher();
    $dispatcher->subscribe('order.placed', function (array $payload) use (&$received): void {
        if ($payload['order_id'] === 'ord-11') {
            throw new RuntimeException('downstream broker timeout');
        }
        $received[] = $payload['order_id'];
    });

    $relay = new OutboxRelay($outbox, $dispatcher);
    $summary = $relay->relayBatch();

    assertSame(['published' => 1, 'failed' => 1], $summary);
    assertSame(['ord-10'], $received);

    $remaining = $outbox->fetchUnpublished();
    assertSame(1, count($remaining));
    assertSame('ord-11', $remaining[0]->getAggregateId());
    assertSame(1, $remaining[0]->getAttempts());
    assertSame('downstream broker timeout', $remaining[0]->getLastError());
});

echo "\nResults: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
