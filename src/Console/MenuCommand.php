<?php

declare(strict_types=1);

namespace App\Console;

use App\Console\Prompt\CommandInputPrompter;
use Override;
use Psl\Ansi;
use Psl\Ansi\Color;
use Psl\Terminal;
use Psl\Terminal\Event;
use Psl\Terminal\Widget;
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use function count;
use function sprintf;

#[AsCommand(name: 'menu', description: 'Display the interactive application menu')]
final class MenuCommand extends Command
{
    /**
     * @param array<string, class-string<Command>> $commands
     */
    public function __construct(
        private readonly ContainerInterface $container,
        private readonly array $commands,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $items = [];
        foreach ($this->commands as $name => $class) {
            if ($name === 'menu') {
                continue;
            }

            $items[] = ['label' => $name, 'command' => $name];
        }
        $items[] = ['label' => 'Quit', 'command' => null];

        $state = new MenuState($items);

        $app = Terminal\Application::create($state, title: 'App Menu');

        $app->on(Event\Key::class, static function (Event\Key $event, MenuState $state) use ($app): void {
            if ($event->is('ctrl+c')) {
                $app->stop();

                return;
            }

            $count = count($state->items);

            if ($event->is('up')) {
                $state->selectedIndex = ($state->selectedIndex - 1 + $count) % $count;

                return;
            }

            if ($event->is('down')) {
                $state->selectedIndex = ($state->selectedIndex + 1) % $count;

                return;
            }

            if ($event->is('enter')) {
                $state->activated = $state->items[$state->selectedIndex]['command'];
                $app->stop();
            }
        });

        $app->run(static function (Terminal\Frame $frame, MenuState $state): void {
            $menuItems = [];
            foreach ($state->items as $item) {
                $menuItems[] = Widget\MenuItem::raw($item['label']);
            }

            Widget\Menu::new($menuItems)
                ->highlight($state->selectedIndex)
                ->scroll($state->scrollOffset)
                ->highlightStyle(Ansi\foreground(Color\bright_white()), Ansi\background(Color\blue()))
                ->render($frame->rect(), $frame->buffer());
        });

        if ($state->activated === null) {
            return Command::SUCCESS;
        }

        $commandClass = $this->commands[$state->activated] ?? null;

        if ($commandClass === null || ! $this->container->has($commandClass)) {
            $output->writeln(sprintf('<error>Command "%s" is not available.</error>', $state->activated));

            return Command::FAILURE;
        }

        /** @var Command $command */
        $command = $this->container->get($commandClass);

        $commandInput = new CommandInputPrompter()->prompt($command);

        if ($commandInput === null) {
            return Command::SUCCESS;
        }

        return $command->run($commandInput, $output);
    }
}
