<?php

declare(strict_types=1);

namespace App\Console;

use App\Command\CreateTable;
use App\Console\Prompt\CommandInputPrompter;
use Override;
use Psl\Type;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Webware\MessageBus\Command\CommandResultInterface;
use Webware\MessageBus\MessageBusInterface;
use Webware\MessageBus\MessageStatus;

use function sprintf;

#[AsCommand(name: 'db:table:create', description: 'Create a new table, collecting one or more columns interactively')]
final class CreateTableCommand extends Command
{
    public function __construct(
        private readonly MessageBusInterface $bus,
        private readonly AddColumnCommand $addColumnCommand,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->addArgument('table', InputArgument::REQUIRED, 'Table name');
        $this->addOption('engine', null, InputOption::VALUE_REQUIRED, 'Storage engine', 'InnoDB');
        $this->addOption('charset', null, InputOption::VALUE_REQUIRED, 'Default character set', 'utf8mb4');
        $this->addOption('if-not-exists', null, InputOption::VALUE_NONE, 'Add IF NOT EXISTS clause');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var string $table */
        $table = $input->getArgument('table');

        $output->writeln('A table must have at least one column.');

        $prompter = new CommandInputPrompter();
        $columns  = [];

        do {
            $columnInput = $prompter->prompt($this->addColumnCommand, presetValues: ['table' => $table]);

            if ($columnInput === null) {
                $output->writeln('<comment>Table creation cancelled.</comment>');

                return Command::SUCCESS;
            }

            $columns[] = $this->addColumnCommand->columnDefinition($columnInput);
        } while ($prompter->confirm('Add another column?', default: false));

        /** @var string $engine */
        $engine = $input->getOption('engine');

        /** @var string $charset */
        $charset = $input->getOption('charset');

        /** @var CommandResultInterface $result */
        $result = $this->bus->handle(new CreateTable(
            $table,
            $columns,
            $engine,
            $charset,
            Type\bool()->coerce($input->getOption('if-not-exists')),
        ));

        if ($result->getStatus() === MessageStatus::Failure) {
            $output->writeln(sprintf('<error>%s</error>', $result->getResult()));

            return Command::FAILURE;
        }

        $output->writeln(sprintf('<info>%s</info>', $result->getResult()));

        return Command::SUCCESS;
    }
}
