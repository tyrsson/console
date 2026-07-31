<?php

declare(strict_types=1);

namespace App\Query;

use Webware\MessageBus\Query\QueryInterface;

final readonly class DescribeTableQuery implements QueryInterface
{
    public function __construct(
        public string $table,
        public ?string $schema = null,
    ) {}
}
