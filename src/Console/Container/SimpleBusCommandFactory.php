<?php

declare(strict_types=1);

namespace App\Console\Container;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Command\Command;
use Webware\MessageBus\MessageBusInterface;

/**
 * Shared factory for console commands whose only dependency is the bus.
 *
 * @internal
 */
final readonly class SimpleBusCommandFactory implements FactoryInterface
{
    public function __invoke(
        ContainerInterface $container,
        string $requestedName,
        ?array $options = null,
    ): Command {
        /** @var MessageBusInterface $bus */
        $bus = $container->get(MessageBusInterface::class);

        return new $requestedName($bus);
    }
}
