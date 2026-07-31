<?php

declare(strict_types=1);

namespace App\Container;

use Laminas\ServiceManager\Factory\FactoryInterface;
use PhpDb\Adapter\AdapterInterface;
use PhpDb\Metadata\MetadataInterface;
use Psr\Container\ContainerInterface;
use Webware\MessageBus\CommandHandlerInterface;

/**
 * Shared factory for Command-side DDL handlers, all of which share the
 * same (AdapterInterface, MetadataInterface) constructor shape.
 *
 * @internal
 */
final readonly class DdlCommandHandlerFactory implements FactoryInterface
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

        return new $requestedName($adapter, $metadata);
    }
}
