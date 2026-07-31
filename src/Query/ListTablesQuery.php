<?php

declare(strict_types=1);

namespace App\Query;

use Webware\MessageBus\Query\QueryInterface;

final readonly class ListTablesQuery implements QueryInterface
{
    public function __construct(
        public ?string $schema = null,
    ) {}
}
