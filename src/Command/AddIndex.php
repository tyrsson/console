<?php

declare(strict_types=1);

namespace App\Command;

use Webware\MessageBus\Command\CommandInterface;

final readonly class AddIndex implements CommandInterface
{
    /**
     * @param list<string> $columns
     */
    public function __construct(
        public string $tableName,
        public array $columns,
        public ?string $name = null,
        public ?string $type = null,
    ) {}
}
