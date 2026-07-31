<?php

declare(strict_types=1);

namespace App\Command;

use Webware\MessageBus\Command\CommandInterface;

final readonly class CreateTable implements CommandInterface
{
    /**
     * @param list<ColumnDefinition> $columns
     */
    public function __construct(
        public string $tableName,
        public array $columns,
        public ?string $engine = null,
        public ?string $charset = null,
        public bool $ifNotExists = false,
    ) {}
}
