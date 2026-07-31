<?php

declare(strict_types=1);

namespace App\Console\Prompt;

enum FieldKind
{
    case Argument;
    case Option;
    case Flag;
}
