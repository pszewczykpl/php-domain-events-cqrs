<?php

declare(strict_types=1);

namespace App\Bus;

use Throwable;

final class LoggingMiddleware implements MiddlewareInterface
{
    /** @var list<array{message: string, status: string, duration_ms: float}> */
    private array $entries = [];

    public function handle(object $message, callable $next): mixed
    {
        $start = microtime(true);
        try {
            $result = $next($message);
            $this->entries[] = [
                'message' => $message::class,
                'status' => 'ok',
                'duration_ms' => round((microtime(true) - $start) * 1000, 3),
            ];
            return $result;
        } catch (Throwable $e) {
            $this->entries[] = [
                'message' => $message::class,
                'status' => 'error:' . $e::class,
                'duration_ms' => round((microtime(true) - $start) * 1000, 3),
            ];
            throw $e;
        }
    }

    /**
     * @return list<array{message: string, status: string, duration_ms: float}>
     */
    public function getEntries(): array
    {
        return $this->entries;
    }
}
