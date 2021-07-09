<?php

declare(strict_types=1);

namespace App\Bus;

use RuntimeException;

final class HandlerNotFoundException extends RuntimeException
{
    public static function forMessage(string $messageClass): self
    {
        return new self('No handler registered for message: ' . $messageClass);
    }
}
