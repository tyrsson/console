<?php

declare(strict_types=1);

namespace App\CommandHandler\Ddl\Container;

use App\CommandHandler\Ddl\ColumnBuilder;
use App\CommandHandler\Ddl\ColumnPluginManager;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Psr\Container\ContainerInterface;

final class ColumnBuilderFactory implements FactoryInterface
{
    public function __invoke(
        ContainerInterface $container,
        string $requestedName,
        ?array $options = null,
    ): ColumnBuilder {
        /** @var ColumnPluginManager $columnPlugins */
        $columnPlugins = $container->get(ColumnPluginManager::class);

        return new ColumnBuilder($columnPlugins);
    }
}
