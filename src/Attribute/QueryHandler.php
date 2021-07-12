<?php

declare(strict_types=1);

namespace App\Attribute;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
final class QueryHandler
{
    /**
     * @param class-string|null $queryClass
     */
    public function __construct(
        private ?string $queryClass = null,
    ) {
    }

    /**
     * @return class-string|null
     */
    public function getQueryClass(): ?string
    {
        return $this->queryClass;
    }
}
