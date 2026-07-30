<?php

declare(strict_types=1);

namespace App\Console\Container;

use App\Console\ReadFileCommand;
use Psr\Container\ContainerInterface;
use Webware\MessageBus\MessageBusInterface;

/** @internal */
final readonly class ReadFileCommandFactory
{
    public function __invoke(ContainerInterface $container): ReadFileCommand
    {
        /** @var MessageBusInterface $bus */
        $bus = $container->get(MessageBusInterface::class);

        return new ReadFileCommand($bus);
    }
}
