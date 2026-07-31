<?php

declare(strict_types=1);

namespace App\Console\Prompt;

use function mb_strlen;

final class PromptField
{
    public string $value;
    public int $cursor;
    public bool $flagValue;

    public function __construct(
        public readonly string $name,
        public readonly string $description,
        public readonly FieldKind $kind,
        public readonly bool $required,
        public readonly bool $isArray,
        string $default = '',
        bool $defaultFlag = false,
    ) {
        $this->value     = $default;
        $this->cursor    = mb_strlen($default);
        $this->flagValue = $defaultFlag;
    }
}
