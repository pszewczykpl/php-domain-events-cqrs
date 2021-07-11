<?php

declare(strict_types=1);

namespace App\Bus;

interface MiddlewareInterface
{
    public function handle(object $message, callable $next): mixed;
}
