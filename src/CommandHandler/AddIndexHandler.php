<?php

declare(strict_types=1);

namespace App\CommandHandler;

use App\Command\AddIndex;
use InvalidArgumentException;
use Override;
use PhpDb\Adapter\AdapterInterface;
use PhpDb\Metadata\MetadataInterface;
use PhpDb\Sql\Ddl\AlterTable;
use PhpDb\Sql\Ddl\Index\Index;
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

final readonly class AddIndexHandler implements CommandHandlerInterface
{
    public function __construct(
        private AdapterInterface $adapter,
        private MetadataInterface $metadata,
    ) {}

    #[Override]
    public function handle(MessageInterface $command): ResultInterface
    {
        if (! $command instanceof AddIndex) {
            throw new InvalidArgumentException(sprintf('%s only handles %s.', self::class, AddIndex::class));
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

        $index = new Index($command->columns, $command->name);
        if ($command->type !== null) {
            $index->setType($command->type);
        }

        $ddl = new AlterTable($command->tableName);
        $ddl->addConstraint($index);

        $sql = new Sql($this->adapter);

        try {
            $this->adapter->query($sql->buildSqlString($ddl), AdapterInterface::QUERY_MODE_EXECUTE);
        } catch (Throwable $exception) {
            return new CommandResult($command, MessageStatus::Failure, $exception->getMessage());
        }

        return new CommandResult(
            $command,
            MessageStatus::Success,
            sprintf('Index added to table "%s".', $command->tableName),
        );
    }
}
