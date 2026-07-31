<?php

declare(strict_types=1);

namespace App\CommandHandler\Ddl;

use App\Command\ColumnDefinition;
use PhpDb\Sql\Ddl\Column\ColumnInterface;

/**
 * Maps a ColumnDefinition to a built PhpDb\Sql\Ddl\Column\* instance via
 * ColumnPluginManager. Shared by CreateTableHandler and AddColumnHandler.
 */
final readonly class ColumnBuilder
{
    public function __construct(
        private ColumnPluginManager $columnPlugins,
    ) {}

    public function build(ColumnDefinition $definition): ColumnInterface
    {
        return $this->columnPlugins->build($definition->type, [
            'name'          => $definition->name,
            'nullable'      => $definition->nullable,
            'default'       => $definition->default,
            'length'        => $definition->length,
            'precision'     => $definition->precision,
            'scale'         => $definition->scale,
            'autoIncrement' => $definition->autoIncrement,
        ]);
    }
}
