<?php

declare(strict_types=1);

namespace App\Console\Container;

use App\Console\MenuCommand;
use Psr\Container\ContainerInterface;

/** @internal */
final readonly class MenuCommandFactory
{
    public function __invoke(ContainerInterface $container): MenuCommand
    {
        /** @var array{console?: array{commands?: array<string, class-string>}} $config */
        $config = $container->get('config');

        return new MenuCommand($container, $config['console']['commands'] ?? []);
    }
}
