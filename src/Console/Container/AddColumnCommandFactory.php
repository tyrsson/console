<?php

declare(strict_types=1);

namespace App\Console\Container;

use App\Console\AddColumnCommand;
use Psr\Container\ContainerInterface;
use Webware\MessageBus\MessageBusInterface;

/** @internal */
final readonly class AddColumnCommandFactory
{
    public function __invoke(ContainerInterface $container): AddColumnCommand
    {
        /** @var MessageBusInterface $bus */
        $bus = $container->get(MessageBusInterface::class);

        return new AddColumnCommand($bus);
    }
}
