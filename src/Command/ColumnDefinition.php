<?php

declare(strict_types=1);

namespace App\Command;

final readonly class ColumnDefinition
{
    public function __construct(
        public string $name,
        public string $type,
        public ?int $length = null,
        public ?int $precision = null,
        public ?int $scale = null,
        public bool $nullable = false,
        public ?string $default = null,
        public bool $autoIncrement = false,
    ) {}
}
