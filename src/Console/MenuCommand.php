<?php

declare(strict_types=1);

namespace App\Console;

use Psl\Ansi;
use Psl\Ansi\Color;
use Psl\Terminal;
use Psl\Terminal\Event;
use Psl\Terminal\Widget;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'menu', description: 'Display the interactive application menu')]
final class MenuCommand extends Command
{
    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $app = Terminal\Application::create(new MenuState(), title: 'App Menu');

        $app->on(Event\Key::class, static function (Event\Key $event, MenuState $_state) use ($app): void {
            if ($event->is('ctrl+c')) {
                $app->stop();
            }
        });

        $app->run(static function (Terminal\Frame $frame, MenuState $state): void {
            Widget\Menu::new([
                Widget\MenuItem::raw('Open File'),
                Widget\MenuItem::raw('Save'),
                Widget\MenuItem::styled([
                    Widget\Span::styled('Quit', Ansi\foreground(Color\red())),
                ]),
            ])
                ->highlight($state->selectedIndex)
                ->scroll($state->scrollOffset)
                ->highlightStyle(Ansi\foreground(Color\bright_white()), Ansi\background(Color\blue()))
                ->render($frame->rect(), $frame->buffer());
        });

        return Command::SUCCESS;
    }
}
