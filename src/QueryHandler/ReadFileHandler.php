<?php

declare(strict_types=1);

namespace App\QueryHandler;

use App\Query\ReadFileQuery;
use InvalidArgumentException;
use Override;
use Psl\File;
use Psl\Filesystem;
use Psl\Type;
use Throwable;
use Webware\MessageBus\MessageInterface;
use Webware\MessageBus\MessageStatus;
use Webware\MessageBus\Query\QueryResult;
use Webware\MessageBus\QueryHandlerInterface;
use Webware\MessageBus\ResultInterface;

use function sprintf;

final class ReadFileHandler implements QueryHandlerInterface
{
    #[Override]
    public function handle(
        MessageInterface $query,
    ): ResultInterface&QueryResult {
        if (! $query instanceof ReadFileQuery) {
            throw new InvalidArgumentException(sprintf('%s only handles %s.', self::class, ReadFileQuery::class));
        }

        if (! Filesystem\exists($query->filePath) || ! Filesystem\is_file($query->filePath)) {
            return new QueryResult(
                $query,
                MessageStatus::Failure,
                sprintf('File "%s" does not exist.', $query->filePath),
            );
        }

        if (! Filesystem\is_readable($query->filePath)) {
            return new QueryResult(
                $query,
                MessageStatus::Failure,
                sprintf('File "%s" is not readable.', $query->filePath),
            );
        }

        try {
            $contents = File\read($query->filePath);
            $decoded  = Type\json_decoded(Type\dict(Type\string(), Type\mixed()))->coerce($contents);
        } catch (Throwable $exception) {
            return new QueryResult($query, MessageStatus::Failure, $exception->getMessage());
        }

        return new QueryResult($query, MessageStatus::Success, $decoded);
    }
}
