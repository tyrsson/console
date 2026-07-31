<?php

declare(strict_types=1);

namespace App;

use App\Command\AddCheckConstraint;
use App\Command\AddColumn;
use App\Command\AddForeignKey;
use App\Command\AddIndex;
use App\Command\AddPrimaryKey;
use App\Command\AddUniqueKey;
use App\Command\CreateTable;
use App\CommandHandler\AddCheckConstraintHandler;
use App\CommandHandler\AddColumnHandler;
use App\CommandHandler\AddForeignKeyHandler;
use App\CommandHandler\AddIndexHandler;
use App\CommandHandler\AddPrimaryKeyHandler;
use App\CommandHandler\AddUniqueKeyHandler;
use App\CommandHandler\CreateTableHandler;
use App\CommandHandler\Ddl\ColumnBuilder;
use App\CommandHandler\Ddl\ColumnPluginManager;
use App\CommandHandler\Ddl\Container\ColumnBuilderFactory;
use App\CommandHandler\Ddl\Container\ColumnPluginManagerFactory;
use App\Console\AddCheckConstraintCommand;
use App\Console\AddColumnCommand;
use App\Console\AddForeignKeyCommand;
use App\Console\AddIndexCommand;
use App\Console\AddPrimaryKeyCommand;
use App\Console\AddUniqueKeyCommand;
use App\Console\Container\AddColumnCommandFactory;
use App\Console\Container\CreateTableCommandFactory;
use App\Console\Container\MenuCommandFactory;
use App\Console\Container\ReadFileCommandFactory;
use App\Console\Container\SimpleBusCommandFactory;
use App\Console\CreateTableCommand;
use App\Console\DescribeTableCommand;
use App\Console\ListTablesCommand;
use App\Console\MenuCommand;
use App\Console\ReadFileCommand;
use App\Container\ColumnDdlCommandHandlerFactory;
use App\Container\DdlCommandHandlerFactory;
use App\Container\MetadataQueryHandlerFactory;
use App\Query\DescribeTableQuery;
use App\Query\ListTablesQuery;
use App\Query\ReadFileQuery;
use App\QueryHandler\DescribeTableHandler;
use App\QueryHandler\ListTablesHandler;
use App\QueryHandler\ReadFileHandler;
use Webware\MessageBus\ConfigProvider as BusProvider;
use Webware\MessageBus\MessageBusInterface;

final readonly class ConfigProvider
{
    public function getCommandMap(): array
    {
        return [
            CreateTable::class        => CreateTableHandler::class,
            AddColumn::class          => AddColumnHandler::class,
            AddPrimaryKey::class      => AddPrimaryKeyHandler::class,
            AddUniqueKey::class       => AddUniqueKeyHandler::class,
            AddForeignKey::class      => AddForeignKeyHandler::class,
            AddCheckConstraint::class => AddCheckConstraintHandler::class,
            AddIndex::class           => AddIndexHandler::class,
        ];
    }

    public function getConsoleConfig(): array
    {
        return [
            'commands' => [
                'menu'                     => MenuCommand::class,
                'file:read'                => ReadFileCommand::class,
                'db:table:create'          => CreateTableCommand::class,
                'db:table:add-column'      => AddColumnCommand::class,
                'db:table:add-primary-key' => AddPrimaryKeyCommand::class,
                'db:table:add-unique'      => AddUniqueKeyCommand::class,
                'db:table:add-foreign-key' => AddForeignKeyCommand::class,
                'db:table:add-check'       => AddCheckConstraintCommand::class,
                'db:table:add-index'       => AddIndexCommand::class,
                'db:schema:tables'         => ListTablesCommand::class,
                'db:table:describe'        => DescribeTableCommand::class,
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
                MenuCommand::class               => MenuCommandFactory::class,
                ReadFileCommand::class           => ReadFileCommandFactory::class,
                CreateTableCommand::class        => CreateTableCommandFactory::class,
                AddColumnCommand::class          => AddColumnCommandFactory::class,
                AddPrimaryKeyCommand::class      => SimpleBusCommandFactory::class,
                AddUniqueKeyCommand::class       => SimpleBusCommandFactory::class,
                AddForeignKeyCommand::class      => SimpleBusCommandFactory::class,
                AddCheckConstraintCommand::class => SimpleBusCommandFactory::class,
                AddIndexCommand::class           => SimpleBusCommandFactory::class,
                ListTablesCommand::class         => SimpleBusCommandFactory::class,
                DescribeTableCommand::class      => SimpleBusCommandFactory::class,
                ColumnPluginManager::class       => ColumnPluginManagerFactory::class,
                ColumnBuilder::class             => ColumnBuilderFactory::class,
                CreateTableHandler::class        => ColumnDdlCommandHandlerFactory::class,
                AddColumnHandler::class          => ColumnDdlCommandHandlerFactory::class,
                AddPrimaryKeyHandler::class      => DdlCommandHandlerFactory::class,
                AddUniqueKeyHandler::class       => DdlCommandHandlerFactory::class,
                AddForeignKeyHandler::class      => DdlCommandHandlerFactory::class,
                AddCheckConstraintHandler::class => DdlCommandHandlerFactory::class,
                AddIndexHandler::class           => DdlCommandHandlerFactory::class,
                ListTablesHandler::class         => MetadataQueryHandlerFactory::class,
                DescribeTableHandler::class      => MetadataQueryHandlerFactory::class,
            ],
        ];
    }

    public function getQueryMap(): array
    {
        return [
            ReadFileQuery::class      => ReadFileHandler::class,
            ListTablesQuery::class    => ListTablesHandler::class,
            DescribeTableQuery::class => DescribeTableHandler::class,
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
