<?php

declare(strict_types=1);

namespace App\QueryHandler;

use Webware\MessageBus\MessageInterface;
use Webware\MessageBus\MessageStatus;
use Webware\MessageBus\Query\QueryResult;
use Webware\MessageBus\QueryHandlerInterface;
use Webware\MessageBus\ResultInterface;

final class ReadFileHandler implements QueryHandlerInterface
{
    #[\Override]
    public function handle(
        MessageInterface $query,
    ): ResultInterface&QueryResult {
        // Implement the query handling logic here
        return new QueryResult();
    }
}
