<?php

declare(strict_types=1);

namespace App\Console;

use App\Command\AddColumn;
use App\Command\ColumnDefinition;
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

#[AsCommand(name: 'db:table:add-column', description: 'Add a column to an existing table')]
final class AddColumnCommand extends Command
{
    public function __construct(
        private readonly MessageBusInterface $bus,
    ) {
        parent::__construct();
    }

    /**
     * Builds a ColumnDefinition from an InputInterface bound to this command's
     * definition. Reused by CreateTableCommand's add-column loop.
     */
    public function columnDefinition(InputInterface $input): ColumnDefinition
    {
        /** @var string $name */
        $name = $input->getArgument('column');

        /** @var string $type */
        $type = $input->getOption('type');

        /** @var ?string $length */
        $length = $input->getOption('length');

        /** @var ?string $precision */
        $precision = $input->getOption('precision');

        /** @var ?string $scale */
        $scale = $input->getOption('scale');

        /** @var ?string $default */
        $default = $input->getOption('default');

        return new ColumnDefinition(
            name         : $name,
            type         : $type,
            length       : $length !== null ? Type\int()->coerce($length) : null,
            precision    : $precision !== null ? Type\int()->coerce($precision) : null,
            scale        : $scale !== null ? Type\int()->coerce($scale) : null,
            nullable     : Type\bool()->coerce($input->getOption('nullable')),
            default      : $default,
            autoIncrement: Type\bool()->coerce($input->getOption('auto-increment')),
        );
    }

    #[Override]
    protected function configure(): void
    {
        $this->addArgument('table', InputArgument::REQUIRED, 'Table name');
        $this->addArgument('column', InputArgument::REQUIRED, 'Column name');
        $this->addOption(
            'type',
            null,
            InputOption::VALUE_REQUIRED,
            'Column type (integer, big_integer, small_integer, varchar, text, boolean, decimal, datetime, date, timestamp, json)',
        );
        $this->addOption('length', null, InputOption::VALUE_REQUIRED, 'Column length');
        $this->addOption('precision', null, InputOption::VALUE_REQUIRED, 'Decimal precision (digits)');
        $this->addOption('scale', null, InputOption::VALUE_REQUIRED, 'Decimal scale');
        $this->addOption('nullable', null, InputOption::VALUE_NONE, 'Allow NULL values');
        $this->addOption('default', null, InputOption::VALUE_REQUIRED, 'Default value');
        $this->addOption('auto-increment', null, InputOption::VALUE_NONE, 'Auto increment column');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var string $table */
        $table = $input->getArgument('table');

        /** @var CommandResultInterface $result */
        $result = $this->bus->handle(new AddColumn($table, $this->columnDefinition($input)));

        if ($result->getStatus() === MessageStatus::Failure) {
            $output->writeln(sprintf('<error>%s</error>', $result->getResult()));

            return Command::FAILURE;
        }

        $output->writeln(sprintf('<info>%s</info>', $result->getResult()));

        return Command::SUCCESS;
    }
}
