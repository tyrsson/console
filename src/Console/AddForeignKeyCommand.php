<?php

declare(strict_types=1);

namespace App\Console;

use App\Command\AddForeignKey;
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

#[AsCommand(name: 'db:table:add-foreign-key', description: 'Add a foreign key constraint to an existing table')]
final class AddForeignKeyCommand extends Command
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
        $this->addOption('name', null, InputOption::VALUE_REQUIRED, 'Constraint name');
        $this->addOption('columns', null, InputOption::VALUE_REQUIRED, 'Comma-separated column names');
        $this->addOption('reference-table', null, InputOption::VALUE_REQUIRED, 'Referenced table name');
        $this->addOption(
            'reference-columns',
            null,
            InputOption::VALUE_REQUIRED,
            'Comma-separated referenced column names',
        );
        $this->addOption('on-delete', null, InputOption::VALUE_REQUIRED, 'ON DELETE rule');
        $this->addOption('on-update', null, InputOption::VALUE_REQUIRED, 'ON UPDATE rule');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var string $table */
        $table = $input->getArgument('table');

        /** @var string $name */
        $name = $input->getOption('name');

        /** @var string $columns */
        $columns = $input->getOption('columns');

        /** @var string $referenceTable */
        $referenceTable = $input->getOption('reference-table');

        /** @var string $referenceColumns */
        $referenceColumns = $input->getOption('reference-columns');

        /** @var ?string $onDelete */
        $onDelete = $input->getOption('on-delete');

        /** @var ?string $onUpdate */
        $onUpdate = $input->getOption('on-update');

        /** @var CommandResultInterface $result */
        $result = $this->bus->handle(new AddForeignKey(
            $table,
            $name,
            array_map(trim(...), explode(',', $columns)),
            $referenceTable,
            array_map(trim(...), explode(',', $referenceColumns)),
            $onDelete,
            $onUpdate,
        ));

        if ($result->getStatus() === MessageStatus::Failure) {
            $output->writeln(sprintf('<error>%s</error>', $result->getResult()));

            return Command::FAILURE;
        }

        $output->writeln(sprintf('<info>%s</info>', $result->getResult()));

        return Command::SUCCESS;
    }
}
