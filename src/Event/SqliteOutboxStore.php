<?php

declare(strict_types=1);

namespace App\Event;

use PDO;

final class SqliteOutboxStore
{
    public function __construct(
        private PDO $pdo,
    ) {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
}
