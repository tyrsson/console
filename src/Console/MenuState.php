<?php

declare(strict_types=1);

namespace App\Console;

final class MenuState
{
    public int         $selectedIndex = 0;
    public int         $scrollOffset  = 0;
    public ?string $activated     = null;

    /**
     * @param list<array{label: string, command: null|string}> $items
     */
    public function __construct(
        public readonly array $items,
    ) {}
}
