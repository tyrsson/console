<?php

declare(strict_types=1);

namespace App;

use App\Console\MenuCommand;
use Webware\MessageBus\ConfigProvider as BusProvider;
use Webware\MessageBus\MessageBusInterface;

final readonly class ConfigProvider
{
    public function getCommandMap(): array
    {
        return [
            // Add command map here
        ];
    }

    public function getConsoleConfig(): array
    {
        return [
            'commands' => [
                'menu' => MenuCommand::class,
            ],
        ];
    }

    public function getDependencies(): array
    {
        return [
            'invokables' => [
                MenuCommand::class => MenuCommand::class,
            ],
            'factories'  => [
                // Add service factories here
            ],
        ];
    }

    public function getQueryMap(): array
    {
        return [
            // Add query map here
        ];
    }

    public function __invoke(): array
    {
        return [
            'dependencies'             => $this->getDependencies(),
            'console'                  => $this->getConsoleConfig(),
            MessageBusInterface::class => [
                BusProvider::COMMAND_MAP_KEY => $this->getCommandMap(),
                BusProvider::QUERY_MAP_KEY   => $this->getQueryMap(),
            ],
        ];
    }
}
