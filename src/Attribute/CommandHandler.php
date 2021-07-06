<?php

declare(strict_types=1);

namespace App\Attribute;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
final class CommandHandler
{
    /**
     * @param class-string|null $commandClass
     */
    public function __construct(
        private ?string $commandClass = null,
    ) {
    }

    /**
     * @return class-string|null
     */
    public function getCommandClass(): ?string
    {
        return $this->commandClass;
    }
}
