<?php

declare(strict_types=1);

namespace App;

use App\Console\Container\MenuCommandFactory;
use App\Console\Container\ReadFileCommandFactory;
use App\Console\MenuCommand;
use App\Console\ReadFileCommand;
use App\Query\ReadFileQuery;
use App\QueryHandler\ReadFileHandler;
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
                'menu'      => MenuCommand::class,
                'file:read' => ReadFileCommand::class,
            ],
        ];
    }

    public function getDependencies(): array
    {
        return [
            'invokables' => [
                ReadFileHandler::class => ReadFileHandler::class,
            ],
            'factories'  => [
                MenuCommand::class     => MenuCommandFactory::class,
                ReadFileCommand::class => ReadFileCommandFactory::class,
            ],
        ];
    }

    public function getQueryMap(): array
    {
        return [
            ReadFileQuery::class => ReadFileHandler::class,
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
