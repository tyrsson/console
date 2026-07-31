<?php

declare(strict_types=1);

namespace App\Container;

use Laminas\ServiceManager\Factory\FactoryInterface;
use PhpDb\Metadata\MetadataInterface;
use Psr\Container\ContainerInterface;
use Webware\MessageBus\QueryHandlerInterface;

/**
 * Shared factory for Query-side metadata handlers, which only need
 * MetadataInterface.
 *
 * @internal
 */
final readonly class MetadataQueryHandlerFactory implements FactoryInterface
{
    public function __invoke(
        ContainerInterface $container,
        string $requestedName,
        ?array $options = null,
    ): QueryHandlerInterface {
        /** @var MetadataInterface $metadata */
        $metadata = $container->get(MetadataInterface::class);

        return new $requestedName($metadata);
    }
}
