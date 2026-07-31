<?php

declare(strict_types=1);

namespace App\Console\Prompt;

use Psl\Ansi;
use Psl\Ansi\Color;
use Psl\Str;
use Psl\Terminal;
use Psl\Terminal\Event;
use Psl\Terminal\Frame;
use Psl\Terminal\Rect;
use Psl\Terminal\Widget;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;

use function array_key_exists;
use function count;
use function explode;
use function max;
use function mb_strlen;
use function mb_substr;
use function min;
use function sprintf;

/**
 * Collects values for a command's arguments/options via the terminal, then
 * builds the ArrayInput to run it with.
 */
final class CommandInputPrompter
{
    private static function onKey(Event\Key $event, PromptState $state): void
    {
        $count = count($state->fields);
        $field = $state->fields[$state->activeIndex];

        if ($event->is('escape')) {
            $state->cancelled = true;

            return;
        }

        if ($event->is('tab') || $event->is('down')) {
            $state->activeIndex = ($state->activeIndex + 1) % $count;

            return;
        }

        if ($event->is('up')) {
            $state->activeIndex = ($state->activeIndex - 1 + $count) % $count;

            return;
        }

        $isLastField = $state->activeIndex === ($count - 1);

        if ($field->kind === FieldKind::Flag && $event->char === ' ') {
            $field->flagValue = ! $field->flagValue;

            return;
        }

        if ($event->is('enter')) {
            if ($isLastField) {
                $state->submitted = true;

                return;
            }

            $state->activeIndex++;

            return;
        }

        if ($field->kind === FieldKind::Flag) {
            return;
        }

        if ($event->is('left')) {
            $field->cursor = max(0, $field->cursor - 1);

            return;
        }

        if ($event->is('right')) {
            $field->cursor = min(mb_strlen($field->value), $field->cursor + 1);

            return;
        }

        if ($event->is('backspace')) {
            if ($field->cursor > 0) {
                $field->value =
                    mb_substr($field->value, 0, $field->cursor - 1) . mb_substr($field->value, $field->cursor);
                $field->cursor--;
            }

            return;
        }

        if ($event->char !== null) {
            $field->value =
                mb_substr($field->value, 0, $field->cursor) . $event->char . mb_substr($field->value, $field->cursor);
            $field->cursor++;
        }
    }

    private static function render(Frame $frame, PromptState $state): void
    {
        $area   = $frame->rect();
        $buffer = $frame->buffer();

        foreach ($state->fields as $i => $field) {
            $y      = $area->y + $i;
            $active = $i === $state->activeIndex;

            $prefix = ($active ? '> ' : '  ') . $field->name . ': ';
            $style  = $active ? [Ansi\foreground(Color\bright_white())] : [];

            $buffer->setString($area->x, $y, $prefix, $style);

            $inputArea = new Rect($area->x + Str\length($prefix), $y, $area->width - Str\length($prefix), 1);

            if ($field->kind === FieldKind::Flag) {
                $buffer->setString($inputArea->x, $y, $field->flagValue ? '[x]' : '[ ]', $style);

                continue;
            }

            Widget\TextInput::new()
                ->value($field->value)
                ->cursor($field->cursor)
                ->placeholder($field->description)
                ->render($inputArea, $buffer);
        }

        $footer = 'Tab/Down: next field   Up: previous field   Space: toggle checkbox   Enter: next/confirm   Esc: cancel';
        $buffer->setString($area->x, $area->y + count($state->fields) + 1, $footer);
    }

    /**
     * @param list<PromptField> $fields
     *
     * @return array<string, string|bool|list<string>>
     */
    private static function toParameters(array $fields): array
    {
        $parameters = [];

        foreach ($fields as $field) {
            $key = $field->kind === FieldKind::Argument ? $field->name : '--' . $field->name;

            if ($field->kind === FieldKind::Flag) {
                if ($field->flagValue) {
                    $parameters[$key] = true;
                }

                continue;
            }

            if ($field->value === '' && ! $field->required) {
                continue;
            }

            $parameters[$key] = $field->isArray ? explode(',', $field->value) : $field->value;
        }

        return $parameters;
    }

    /**
     * A single-field yes/no confirmation prompt, e.g. "Add another column?".
     */
    public function confirm(string $message, bool $default = true): bool
    {
        $state = new ConfirmState($message, $default);

        $app = Terminal\Application::create($state, title: $message);

        $app->on(Event\Key::class, static function (Event\Key $event, ConfirmState $state) use ($app): void {
            if ($event->is('escape')) {
                $state->cancelled = true;
                $app->stop();

                return;
            }

            if ($event->char !== null && Str\lowercase($event->char) === 'y') {
                $state->confirmed = true;
                $app->stop();

                return;
            }

            if ($event->char !== null && Str\lowercase($event->char) === 'n') {
                $state->confirmed = false;
                $app->stop();

                return;
            }

            if ($event->is('enter')) {
                $app->stop();
            }
        });

        $app->run(static function (Frame $frame, ConfirmState $state): void {
            $area = $frame->rect();

            $buffer = $frame->buffer();
            $hint   = $state->default ? '[Y/n]' : '[y/N]';
            $buffer->setString($area->x, $area->y, sprintf('%s %s ', $state->message, $hint));
        });

        if ($state->cancelled) {
            return false;
        }

        return $state->confirmed ?? $state->default;
    }

    /**
     * @param array<string, string|bool> $presetValues Fields whose name is present here are skipped
     *                                                  from the interactive prompt and injected directly.
     */
    public function prompt(Command $command, array $presetValues = []): ?ArrayInput
    {
        $definition = $command->getNativeDefinition();

        $fields = [];
        foreach ($definition->getArguments() as $argument) {
            if (array_key_exists($argument->getName(), $presetValues)) {
                continue;
            }

            $fields[] = new PromptField(
                name       : $argument->getName(),
                description: $argument->getDescription(),
                kind       : FieldKind::Argument,
                required   : $argument->isRequired(),
                isArray    : $argument->isArray(),
                default    : (string) ($argument->getDefault() ?? ''),
            );
        }

        foreach ($definition->getOptions() as $option) {
            if (array_key_exists('--' . $option->getName(), $presetValues)) {
                continue;
            }

            $isFlag = ! $option->acceptValue();

            $fields[] = new PromptField(
                name       : $option->getName(),
                description: $option->getDescription(),
                kind       : $isFlag ? FieldKind::Flag : FieldKind::Option,
                required   : false,
                isArray    : $option->isArray(),
                default    : $isFlag ? '' : (string) ($option->getDefault() ?? ''),
                defaultFlag: $isFlag && $option->getDefault() === true,
            );
        }

        // Nothing left to collect, skip the interactive step entirely.
        if ($fields === []) {
            return new ArrayInput($presetValues, $definition);
        }

        $state = new PromptState($fields);

        $app = Terminal\Application::create($state, title: sprintf('%s — input', (string) $command->getName()));

        $app->on(Event\Key::class, static function (Event\Key $event, PromptState $state) use ($app): void {
            self::onKey($event, $state);

            if ($state->submitted || $state->cancelled) {
                $app->stop();
            }
        });

        $app->run(static function (Frame $frame, PromptState $state): void {
            self::render($frame, $state);
        });

        if ($state->cancelled) {
            return null;
        }

        return new ArrayInput([...$presetValues, ...self::toParameters($state->fields)], $definition);
    }
}
