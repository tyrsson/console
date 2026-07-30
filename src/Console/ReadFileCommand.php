<?php

declare(strict_types=1);

namespace App\Console;

use App\Query\ReadFileQuery;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Webware\MessageBus\MessageBusInterface;
use Webware\MessageBus\MessageStatus;
use Webware\MessageBus\Query\QueryResultInterface;

use function json_encode;
use function sprintf;

use const JSON_PRETTY_PRINT;

#[AsCommand(name: 'file:read', description: 'Read and display the contents of a JSON file via the ReadFileQuery')]
final class ReadFileCommand extends Command
{
    public function __construct(
        private readonly MessageBusInterface $bus,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->addArgument(
            'path',
            InputArgument::OPTIONAL,
            'Path to the file to read',
            'data/fixtures/sample.json',
        );
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var string $path */
        $path = $input->getArgument('path');

        /** @var QueryResultInterface $result */
        $result = $this->bus->handle(new ReadFileQuery($path));

        if ($result->getStatus() === MessageStatus::Failure) {
            $output->writeln(sprintf('<error>%s</error>', $result->getResult()));

            return Command::FAILURE;
        }

        $output->writeln(json_encode($result->getResult(), JSON_PRETTY_PRINT));

        return Command::SUCCESS;
    }
}
