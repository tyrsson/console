<?php

declare(strict_types=1);

namespace App\CommandHandler;

use App\Command\AddForeignKey;
use InvalidArgumentException;
use Override;
use PhpDb\Adapter\AdapterInterface;
use PhpDb\Metadata\MetadataInterface;
use PhpDb\Sql\Ddl\AlterTable;
use PhpDb\Sql\Ddl\Constraint\ForeignKey;
use PhpDb\Sql\Sql;
use Throwable;
use Webware\MessageBus\Command\CommandResult;
use Webware\MessageBus\CommandHandlerInterface;
use Webware\MessageBus\MessageInterface;
use Webware\MessageBus\MessageStatus;
use Webware\MessageBus\ResultInterface;

use function array_diff;
use function implode;
use function in_array;
use function sprintf;

final readonly class AddForeignKeyHandler implements CommandHandlerInterface
{
    public function __construct(
        private AdapterInterface $adapter,
        private MetadataInterface $metadata,
    ) {}

    #[Override]
    public function handle(MessageInterface $command): ResultInterface
    {
        if (! $command instanceof AddForeignKey) {
            throw new InvalidArgumentException(sprintf('%s only handles %s.', self::class, AddForeignKey::class));
        }

        if (! in_array($command->tableName, $this->metadata->getTableNames(), true)) {
            return new CommandResult(
                $command,
                MessageStatus::Failure,
                sprintf('Table "%s" does not exist.', $command->tableName),
            );
        }

        $unknownColumns = array_diff($command->columns, $this->metadata->getColumnNames($command->tableName));
        if ($unknownColumns !== []) {
            return new CommandResult(
                $command,
                MessageStatus::Failure,
                sprintf('Unknown column(s) "%s" on table "%s".', implode(', ', $unknownColumns), $command->tableName),
            );
        }

        if (! in_array($command->referenceTable, $this->metadata->getTableNames(), true)) {
            return new CommandResult(
                $command,
                MessageStatus::Failure,
                sprintf('Reference table "%s" does not exist.', $command->referenceTable),
            );
        }

        $unknownReferenceColumns = array_diff(
            $command->referenceColumns,
            $this->metadata->getColumnNames($command->referenceTable),
        );
        if ($unknownReferenceColumns !== []) {
            return new CommandResult(
                $command,
                MessageStatus::Failure,
                sprintf(
                    'Unknown column(s) "%s" on reference table "%s".',
                    implode(', ', $unknownReferenceColumns),
                    $command->referenceTable,
                ),
            );
        }

        $ddl = new AlterTable($command->tableName);
        $ddl->addConstraint(new ForeignKey(
            $command->name,
            $command->columns,
            $command->referenceTable,
            $command->referenceColumns,
            $command->onDelete,
            $command->onUpdate,
        ));

        $sql = new Sql($this->adapter);

        try {
            $this->adapter->query($sql->buildSqlString($ddl), AdapterInterface::QUERY_MODE_EXECUTE);
        } catch (Throwable $exception) {
            return new CommandResult($command, MessageStatus::Failure, $exception->getMessage());
        }

        return new CommandResult(
            $command,
            MessageStatus::Success,
            sprintf('Foreign key "%s" added to table "%s".', $command->name, $command->tableName),
        );
    }
}
