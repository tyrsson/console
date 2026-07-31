<?php

declare(strict_types=1);

namespace App\CommandHandler\Ddl\Container;

use Laminas\ServiceManager\Factory\FactoryInterface;
use PhpDb\Sql\Ddl\Column\ColumnInterface;
use Psr\Container\ContainerInterface;

/**
 * Builds Column subtypes whose constructor matches the base
 * PhpDb\Sql\Ddl\Column\Column shape: (name, nullable, default, options).
 */
final class ColumnFactory implements FactoryInterface
{
    public function __invoke(
        ContainerInterface $container,
        string $requestedName,
        ?array $options = null,
    ): ColumnInterface {
        $options ??= [];

        $columnOptions = $options['autoIncrement'] ?? false ? ['auto_increment' => true] : [];
        if (isset($options['length'])) {
            $columnOptions['length'] = $options['length'];
        }

        return new $requestedName(
            $options['name'],
            $options['nullable'] ?? false,
            $options['default'] ?? null,
            $columnOptions,
        );
    }
}
