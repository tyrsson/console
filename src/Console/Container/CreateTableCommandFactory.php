<?php

declare(strict_types=1);

namespace App\Console\Container;

use App\Console\AddColumnCommand;
use App\Console\CreateTableCommand;
use Psr\Container\ContainerInterface;
use Webware\MessageBus\MessageBusInterface;

/** @internal */
final readonly class CreateTableCommandFactory
{
    public function __invoke(ContainerInterface $container): CreateTableCommand
    {
        /** @var MessageBusInterface $bus */
        $bus = $container->get(MessageBusInterface::class);

        /** @var AddColumnCommand $addColumnCommand */
        $addColumnCommand = $container->get(AddColumnCommand::class);

        return new CreateTableCommand($bus, $addColumnCommand);
    }
}
