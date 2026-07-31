<?php

declare(strict_types=1);

namespace App\CommandHandler;

use App\Command\AddColumn;
use App\CommandHandler\Ddl\ColumnBuilder;
use InvalidArgumentException;
use Override;
use PhpDb\Adapter\AdapterInterface;
use PhpDb\Metadata\MetadataInterface;
use PhpDb\Sql\Ddl\AlterTable;
use PhpDb\Sql\Sql;
use Throwable;
use Webware\MessageBus\Command\CommandResult;
use Webware\MessageBus\CommandHandlerInterface;
use Webware\MessageBus\MessageInterface;
use Webware\MessageBus\MessageStatus;
use Webware\MessageBus\ResultInterface;

use function in_array;
use function sprintf;

final readonly class AddColumnHandler implements CommandHandlerInterface
{
    public function __construct(
        private AdapterInterface $adapter,
        private MetadataInterface $metadata,
        private ColumnBuilder $columnBuilder,
    ) {}

    #[Override]
    public function handle(MessageInterface $command): ResultInterface
    {
        if (! $command instanceof AddColumn) {
            throw new InvalidArgumentException(sprintf('%s only handles %s.', self::class, AddColumn::class));
        }

        if (! in_array($command->tableName, $this->metadata->getTableNames(), true)) {
            return new CommandResult(
                $command,
                MessageStatus::Failure,
                sprintf('Table "%s" does not exist.', $command->tableName),
            );
        }

        if (in_array($command->column->name, $this->metadata->getColumnNames($command->tableName), true)) {
            return new CommandResult(
                $command,
                MessageStatus::Failure,
                sprintf('Column "%s" already exists on table "%s".', $command->column->name, $command->tableName),
            );
        }

        $ddl = new AlterTable($command->tableName);
        $ddl->addColumn($this->columnBuilder->build($command->column));

        $sql = new Sql($this->adapter);

        try {
            $this->adapter->query($sql->buildSqlString($ddl), AdapterInterface::QUERY_MODE_EXECUTE);
        } catch (Throwable $exception) {
            return new CommandResult($command, MessageStatus::Failure, $exception->getMessage());
        }

        return new CommandResult(
            $command,
            MessageStatus::Success,
            sprintf('Column "%s" added to table "%s".', $command->column->name, $command->tableName),
        );
    }
}
