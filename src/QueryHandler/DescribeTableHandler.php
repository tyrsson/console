<?php

declare(strict_types=1);

namespace App\QueryHandler;

use App\Query\DescribeTableQuery;
use InvalidArgumentException;
use Override;
use PhpDb\Metadata\MetadataInterface;
use PhpDb\Metadata\Object\ColumnObject;
use PhpDb\Metadata\Object\ConstraintObject;
use Throwable;
use Webware\MessageBus\MessageInterface;
use Webware\MessageBus\MessageStatus;
use Webware\MessageBus\Query\QueryResult;
use Webware\MessageBus\QueryHandlerInterface;
use Webware\MessageBus\ResultInterface;

use function array_map;
use function in_array;
use function sprintf;

final readonly class DescribeTableHandler implements QueryHandlerInterface
{
    public function __construct(
        private MetadataInterface $metadata,
    ) {}

    #[Override]
    public function handle(MessageInterface $query): ResultInterface
    {
        if (! $query instanceof DescribeTableQuery) {
            throw new InvalidArgumentException(sprintf('%s only handles %s.', self::class, DescribeTableQuery::class));
        }

        if (! in_array($query->table, $this->metadata->getTableNames($query->schema), true)) {
            return new QueryResult(
                $query,
                MessageStatus::Failure,
                sprintf('Table "%s" does not exist.', $query->table),
            );
        }

        try {
            $columns     = $this->metadata->getColumns($query->table, $query->schema);
            $constraints = $this->metadata->getConstraints($query->table, $query->schema);
        } catch (Throwable $exception) {
            return new QueryResult($query, MessageStatus::Failure, $exception->getMessage());
        }

        return new QueryResult($query, MessageStatus::Success, [
            'table'       => $query->table,
            'columns'     => array_map($this->columnToArray(...), $columns),
            'constraints' => array_map($this->constraintToArray(...), $constraints),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function columnToArray(ColumnObject $column): array
    {
        return [
            'name'            => $column->getName(),
            'dataType'        => $column->getDataType(),
            'nullable'        => $column->getIsNullable(),
            'default'         => $column->getColumnDefault(),
            'length'          => $column->getCharacterMaximumLength(),
            'precision'       => $column->getNumericPrecision(),
            'scale'           => $column->getNumericScale(),
            'unsigned'        => $column->getNumericUnsigned(),
            'ordinalPosition' => $column->getOrdinalPosition(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function constraintToArray(ConstraintObject $constraint): array
    {
        return [
            'name'              => $constraint->getName(),
            'type'              => $constraint->getType(),
            'columns'           => $constraint->getColumns(),
            'referencedTable'   => $constraint->getReferencedTableName(),
            'referencedColumns' => $constraint->getReferencedColumns(),
            'onDelete'          => $constraint->getDeleteRule(),
            'onUpdate'          => $constraint->getUpdateRule(),
            'checkClause'       => $constraint->getCheckClause(),
        ];
    }
}
