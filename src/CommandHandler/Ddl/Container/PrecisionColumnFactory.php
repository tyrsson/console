<?php

declare(strict_types=1);

namespace App\CommandHandler\Ddl\Container;

use Laminas\ServiceManager\Factory\FactoryInterface;
use PhpDb\Sql\Ddl\Column\ColumnInterface;
use Psr\Container\ContainerInterface;

/**
 * Builds Column subtypes whose constructor matches the
 * PhpDb\Sql\Ddl\Column\AbstractPrecisionColumn shape:
 * (name, digits, decimal, nullable, default, options).
 */
final class PrecisionColumnFactory implements FactoryInterface
{
    public function __invoke(
        ContainerInterface $container,
        string $requestedName,
        ?array $options = null,
    ): ColumnInterface {
        $options ??= [];

        return new $requestedName(
            $options['name'],
            $options['precision'] ?? null,
            $options['scale'] ?? null,
            $options['nullable'] ?? false,
            $options['default'] ?? null,
        );
    }
}
