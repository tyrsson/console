<?php

declare(strict_types=1);

namespace App\CommandHandler;

use App\Command\CreateTable;
use App\CommandHandler\Ddl\ColumnBuilder;
use InvalidArgumentException;
use Override;
use PhpDb\Adapter\AdapterInterface;
use PhpDb\Metadata\MetadataInterface;
use PhpDb\Sql\Ddl\CreateTable as CreateTableDdl;
use PhpDb\Sql\Literal;
use PhpDb\Sql\Sql;
use Throwable;
use Webware\MessageBus\Command\CommandResult;
use Webware\MessageBus\CommandHandlerInterface;
use Webware\MessageBus\MessageInterface;
use Webware\MessageBus\MessageStatus;
use Webware\MessageBus\ResultInterface;

use function in_array;
use function sprintf;

final readonly class CreateTableHandler implements CommandHandlerInterface
{
    public function __construct(
        private AdapterInterface $adapter,
        private MetadataInterface $metadata,
        private ColumnBuilder $columnBuilder,
    ) {}

    #[Override]
    public function handle(MessageInterface $command): ResultInterface
    {
        if (! $command instanceof CreateTable) {
            throw new InvalidArgumentException(sprintf('%s only handles %s.', self::class, CreateTable::class));
        }

        if (in_array($command->tableName, $this->metadata->getTableNames(), true)) {
            return new CommandResult(
                $command,
                MessageStatus::Failure,
                sprintf('Table "%s" already exists.', $command->tableName),
            );
        }

        $ddl = new CreateTableDdl($command->tableName);
        $ddl->ifNotExists($command->ifNotExists);

        foreach ($command->columns as $definition) {
            $ddl->addColumn($this->columnBuilder->build($definition));
        }

        if ($command->engine !== null) {
            $ddl->setOption('ENGINE', new Literal($command->engine));
        }

        if ($command->charset !== null) {
            $ddl->setOption('CHARACTER SET', new Literal($command->charset));
        }

        $sql = new Sql($this->adapter);

        try {
            $this->adapter->query($sql->buildSqlString($ddl), AdapterInterface::QUERY_MODE_EXECUTE);
        } catch (Throwable $exception) {
            return new CommandResult($command, MessageStatus::Failure, $exception->getMessage());
        }

        return new CommandResult(
            $command,
            MessageStatus::Success,
            sprintf('Table "%s" created.', $command->tableName),
        );
    }
}
