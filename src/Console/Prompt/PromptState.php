<?php

declare(strict_types=1);

namespace App\Console\Prompt;

final class PromptState
{
    public int  $activeIndex = 0;
    public bool $submitted   = false;
    public bool $cancelled   = false;

    /**
     * @param list<PromptField> $fields
     */
    public function __construct(
        public readonly array $fields,
    ) {}
}
