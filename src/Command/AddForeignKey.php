<?php

declare(strict_types=1);

namespace App\Command;

use Webware\MessageBus\Command\CommandInterface;

final readonly class AddForeignKey implements CommandInterface
{
    /**
     * @param list<string> $columns
     * @param list<string> $referenceColumns
     */
    public function __construct(
        public string $tableName,
        public string $name,
        public array $columns,
        public string $referenceTable,
        public array $referenceColumns,
        public ?string $onDelete = null,
        public ?string $onUpdate = null,
    ) {}
}
