<?php

declare(strict_types=1);

namespace App\QueryHandler;

use App\Query\ListTablesQuery;
use InvalidArgumentException;
use Override;
use PhpDb\Metadata\MetadataInterface;
use Throwable;
use Webware\MessageBus\MessageInterface;
use Webware\MessageBus\MessageStatus;
use Webware\MessageBus\Query\QueryResult;
use Webware\MessageBus\QueryHandlerInterface;
use Webware\MessageBus\ResultInterface;

use function sprintf;

final readonly class ListTablesHandler implements QueryHandlerInterface
{
    public function __construct(
        private MetadataInterface $metadata,
    ) {}

    #[Override]
    public function handle(MessageInterface $query): ResultInterface
    {
        if (! $query instanceof ListTablesQuery) {
            throw new InvalidArgumentException(sprintf('%s only handles %s.', self::class, ListTablesQuery::class));
        }

        try {
            $tableNames = $this->metadata->getTableNames($query->schema);
        } catch (Throwable $exception) {
            return new QueryResult($query, MessageStatus::Failure, $exception->getMessage());
        }

        return new QueryResult($query, MessageStatus::Success, $tableNames);
    }
}
