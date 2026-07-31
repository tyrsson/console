<?php

declare(strict_types=1);

namespace App\Console\Prompt;

final class ConfirmState
{
    public ?bool $confirmed = null;
    public bool      $cancelled = false;

    public function __construct(
        public readonly string $message,
        public readonly bool $default,
    ) {}
}
