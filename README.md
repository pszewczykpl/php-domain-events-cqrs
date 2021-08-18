# php-domain-events-cqrs

Lightweight DDD/CQRS micro-kernel in PHP 8.0 featuring PHP 8 attribute-based command/query handlers, a composable middleware bus, and a PDO SQLite transactional outbox store.

## Architecture

```text
src/
├── Attribute/  # #[CommandHandler], #[QueryHandler]
├── Bus/        # CommandBus, QueryBus, MiddlewareInterface, LoggingMiddleware
└── Event/      # DomainEventInterface, EventDispatcher, SqliteOutboxStore, OutboxRelay
```

- **Attribute-Based Handler Discovery**: mark handler methods with `#[CommandHandler]` or `#[QueryHandler]` and register handler objects directly on the bus. Duplicate registrations fail fast.
- **Composable Bus Middleware**: wrap command/query execution with cross-cutting concerns such as `LoggingMiddleware`.
- **SQLite Outbox Pattern**: persist domain events in `outbox_events` via PDO SQLite and relay them reliably with `OutboxRelay`, recording attempt counts and failure messages on downstream errors.

## Running Tests

```bash
php tests/run.php
```

With Docker:

```bash
docker build -t php-domain-events-cqrs .
docker run --rm php-domain-events-cqrs
```

## License

MIT (c) 2021 Piotr Szewczyk
