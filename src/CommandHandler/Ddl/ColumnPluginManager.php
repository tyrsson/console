<?php

declare(strict_types=1);

namespace App\CommandHandler\Ddl;

use Laminas\ServiceManager\AbstractSingleInstancePluginManager;
use PhpDb\Sql\Ddl\Column\ColumnInterface;

/**
 * Builds PhpDb\Sql\Ddl\Column\* instances by short alias or FQCN. Use build()
 * so per-call constructor arguments (name, nullable, default, length, ...)
 * are honored instead of a cached singleton.
 *
 * @template-extends AbstractSingleInstancePluginManager<ColumnInterface>
 */
final class ColumnPluginManager extends AbstractSingleInstancePluginManager
{
    protected string $instanceOf = ColumnInterface::class;
}
