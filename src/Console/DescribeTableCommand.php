<?php

declare(strict_types=1);

namespace App\Console;

use App\Query\DescribeTableQuery;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Webware\MessageBus\MessageBusInterface;
use Webware\MessageBus\MessageStatus;
use Webware\MessageBus\Query\QueryResultInterface;

use function json_encode;
use function sprintf;

use const JSON_PRETTY_PRINT;

#[AsCommand(name: 'db:table:describe', description: 'Describe a table\'s columns and constraints')]
final class DescribeTableCommand extends Command
{
    public function __construct(
        private readonly MessageBusInterface $bus,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->addArgument('table', InputArgument::REQUIRED, 'Table name');
        $this->addOption('schema', null, InputOption::VALUE_REQUIRED, 'Schema name');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var string $table */
        $table = $input->getArgument('table');

        /** @var ?string $schema */
        $schema = $input->getOption('schema');

        /** @var QueryResultInterface $result */
        $result = $this->bus->handle(new DescribeTableQuery($table, $schema));

        if ($result->getStatus() === MessageStatus::Failure) {
            $output->writeln(sprintf('<error>%s</error>', $result->getResult()));

            return Command::FAILURE;
        }

        $output->writeln(json_encode($result->getResult(), JSON_PRETTY_PRINT));

        return Command::SUCCESS;
    }
}
