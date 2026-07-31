<?php

declare(strict_types=1);

namespace App\Console;

use App\Command\AddPrimaryKey;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Webware\MessageBus\Command\CommandResultInterface;
use Webware\MessageBus\MessageBusInterface;
use Webware\MessageBus\MessageStatus;

use function array_map;
use function explode;
use function sprintf;
use function trim;

#[AsCommand(name: 'db:table:add-primary-key', description: 'Add a primary key constraint to an existing table')]
final class AddPrimaryKeyCommand extends Command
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
        $this->addOption('columns', null, InputOption::VALUE_REQUIRED, 'Comma-separated column names');
        $this->addOption('name', null, InputOption::VALUE_REQUIRED, 'Constraint name');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var string $table */
        $table = $input->getArgument('table');

        /** @var string $columns */
        $columns = $input->getOption('columns');

        /** @var ?string $name */
        $name = $input->getOption('name');

        /** @var CommandResultInterface $result */
        $result = $this->bus->handle(new AddPrimaryKey(
            $table,
            array_map(trim(...), explode(',', $columns)),
            $name,
        ));

        if ($result->getStatus() === MessageStatus::Failure) {
            $output->writeln(sprintf('<error>%s</error>', $result->getResult()));

            return Command::FAILURE;
        }

        $output->writeln(sprintf('<info>%s</info>', $result->getResult()));

        return Command::SUCCESS;
    }
}
