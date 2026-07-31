<?php

declare(strict_types=1);

namespace App\Container;

use App\CommandHandler\Ddl\ColumnBuilder;
use Laminas\ServiceManager\Factory\FactoryInterface;
use PhpDb\Adapter\AdapterInterface;
use PhpDb\Metadata\MetadataInterface;
use Psr\Container\ContainerInterface;
use Webware\MessageBus\CommandHandlerInterface;

/**
 * Shared factory for Command-side DDL handlers that also build Column
 * instances (CreateTableHandler, AddColumnHandler).
 *
 * @internal
 */
final readonly class ColumnDdlCommandHandlerFactory implements FactoryInterface
{
    public function __invoke(
        ContainerInterface $container,
        string $requestedName,
        ?array $options = null,
    ): CommandHandlerInterface {
        /** @var AdapterInterface $adapter */
        $adapter = $container->get(AdapterInterface::class);

        /** @var MetadataInterface $metadata */
        $metadata = $container->get(MetadataInterface::class);

        /** @var ColumnBuilder $columnBuilder */
        $columnBuilder = $container->get(ColumnBuilder::class);

        return new $requestedName($adapter, $metadata, $columnBuilder);
    }
}
