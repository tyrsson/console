# Research: Command Introspection & mezzio-tooling Integration

Notes from investigating (1) how to introspect Symfony Console `Command`
options/arguments for a PSL-driven TUI layer, and (2) whether/how
`mezzio/mezzio-tooling` commands could be surfaced in this project's menu
as a developer quality-of-life bridge during migration off mezzio-tooling.

## 1. Introspecting Symfony `Command` options/arguments

`Symfony\Component\Console\Command\Command` does **not** expose a
`getOptions()` method directly. Instead:

- `Command::getDefinition(): InputDefinition` — returns
  `fullDefinition ?? getNativeDefinition()`. After a command has been added
  to an `Application`, this can include options merged in from the
  application-level definition (e.g. `--help`, `--verbose`, `--quiet`).
- `Command::getNativeDefinition(): InputDefinition` — the command's own
  declared definition, before merging with the application. Use this if you
  want only the options the command itself defines.
- `InputDefinition::getOptions(): InputOption[]` and
  `InputDefinition::getArguments(): InputArgument[]` give the actual
  metadata.

Usage pattern:

```php
$definition = $command->getNativeDefinition();

foreach ($definition->getOptions() as $option) {
    // InputOption
    $option->getName();
    $option->getShortcut();
    $option->getDescription();
    $option->getDefault();
    $option->isValueRequired();
    $option->isArray();
    $option->isNegatable();
}

foreach ($definition->getArguments() as $argument) {
    // InputArgument
    $argument->getName();
    $argument->getDescription();
    $argument->getDefault();
    $argument->isRequired();
}
```

Key caveats:

- This metadata is purely declarative (name, shortcut, description,
  default, required-ness). There is no "current value" until a command is
  actually run with a bound `InputInterface` (e.g. `ArrayInput`), at which
  point `InputInterface::getOptions()`/`getOption($name)` reflect the values
  supplied for that invocation — a separate concern from the static
  definition.
- Since commands in this project are resolved through the
  ServiceManager-backed `ContainerCommandLoader`
  (see [bin/console](../bin/console)), each command instance can be pulled
  from the container, its `getNativeDefinition()` inspected, and a PSL
  (`Psl\Ansi` / `Psl\Terminal`) menu/prompt built directly from the
  resulting `InputOption`/`InputArgument` lists — without needing any of
  Symfony's own I/O helpers (`SymfonyStyle`, question helpers, etc.).
  Symfony's `Input`/`ArrayInput` only re-enter the picture at the point
  values are actually bound and the command is `run()`.

**Conclusion:** viable path for a PSL-driven presentation layer over
Symfony Console commands.

## 2. Surfacing `mezzio/mezzio-tooling` commands in the menu

Motivation: this project's stated goal
(see [docs/project-goals.md](project-goals.md)) is to be a drop-in
replacement for mezzio-tooling. Rather than an all-or-nothing cutover,
detecting mezzio-tooling when installed and surfacing its commands
alongside this project's own would be a developer quality-of-life
improvement during migration.

### How mezzio-tooling actually works (confirmed via upstream README)

Corrects an earlier assumption in this discussion that mezzio-tooling
manually instantiated (`new`) its commands outside of any container. It
does not:

- mezzio-tooling commands are exposed for **laminas-cli** and invoked via
  `vendor/bin/laminas`.
- laminas-cli itself is built on Symfony Console with a
  ServiceManager/container-backed `ContainerCommandLoader` — the same
  architectural pattern already used in this project's [bin/console](../bin/console).
- mezzio-tooling ships `ConfigProvider` classes that register
  factories/invokables for its commands in the DI container, exactly like
  this project's own [src/ConfigProvider.php](../src/ConfigProvider.php).
- Commands are declared under a top-level `laminas-cli` config key
  (`laminas-cli` → `commands`), analogous to this project's own `console`
  → `commands` key — **not** the `console` key itself.
- Example commands: `mezzio:handler:create`, `mezzio:factory:create`,
  `mezzio:middleware:create`, `mezzio:middleware:migrate-from-interop`,
  `mezzio:middleware:to-request-handler`, `mezzio:module:create`,
  `mezzio:module:register`, `mezzio:module:deregister`,
  `mezzio:routes:list`.
- Some commands rely on additional container services being registered to
  function fully — e.g. `mezzio:routes:list` depends on a
  `Mezzio\Tooling\Routes\ConfigLoaderInterface` (default implementation
  reads `config/routes.php` and any loaded `ConfigProvider`'s routes; a
  custom implementation can be registered as an alias for that interface
  if needed).

### Current constraint: laminas-servicemanager major version conflict

This integration is not *installable/testable* today, but it is not a
gating factor for building it: `mezzio/mezzio` (and therefore
`mezzio-tooling`) is currently pinned to `laminas-servicemanager` `^3.x`,
while this project depends on `laminas-servicemanager` `^4.x` (confirmed
via [vendor/laminas/laminas-servicemanager/composer.json](../vendor/laminas/laminas-servicemanager/composer.json)).
Composer cannot resolve two different major versions of the same package
into one `composer.lock`, so a project cannot have both `mezzio-tooling`
and this project installed simultaneously while that constraint stands.

The integration plan below should still be built now, guarded by the
detection check, so that it's simply dormant/inert until it can be
exercised. Once mezzio-tooling's dependencies are updated to support
`laminas-servicemanager` `^4.x` (and newer PHP versions generally), the
Composer-level conflict resolves on its own and this already-built
integration will just work with no further changes needed on this
project's side. Users get the unified-menu quality-of-life improvement for
free at that point.

### Integration plan

1. **Detect installation.** Prefer
   `Composer\InstalledVersions::isInstalled('mezzio/mezzio-tooling')`
   (available via [vendor/composer/InstalledVersions.php](../vendor/composer/InstalledVersions.php))
   over probing for an arbitrary class name — more robust than the
   existing `class_exists()` check used for
   `Webware\Traccio\ConfigProvider` in [config/config.php](../config/config.php),
   though that same guard pattern is the established precedent in this
   codebase.
2. **Merge its config.** Add mezzio-tooling's `ConfigProvider` class(es) to
   the `ConfigAggregator` list in [config/config.php](../config/config.php),
   guarded by the detection check above — same pattern already used for
   `PhpDb\ConfigProvider`, `PhpDb\Mysql\ConfigProvider`, and conditionally
   for `Webware\Traccio\ConfigProvider`. Because `laminas-cli` is a plain
   top-level config key, `ConfigAggregator` merges it into the final config
   automatically — no special-casing needed in the aggregator itself.
3. **Combine command maps at the loader.** The only code change actually
   required is in [bin/console](../bin/console), where both config keys
   need to be combined when building the `ContainerCommandLoader`:

   ```php
   $commands = array_merge(
       $config['console']['commands'] ?? [],
       $config['laminas-cli']['commands'] ?? [],
   );

   $application->setCommandLoader(new ContainerCommandLoader($container, $commands));
   ```

### Remaining risks

- Some mezzio-tooling commands expect mezzio-specific config/services
  (template renderer, `config/routes.php`, module path conventions) that
  won't exist in a non-Mezzio project — they may appear in the menu but
  fail at runtime if those dependencies aren't present. Whether to
  list-and-attempt vs. gate visibility based on detected config keys is an
  open decision.
- Worth confirming the exact `laminas-cli` config key/shape by requiring
  the package and inspecting its `ConfigProvider` directly, rather than
  relying solely on documentation, before wiring this up.

**Conclusion:** the container/DI models line up closely enough that
merging mezzio-tooling's commands into this project's menu would be a
straightforward integration, not a rewrite — gated by a single detection
check and a one-line merge in `bin/console`. The only thing standing in
the way is the `laminas-servicemanager` `^3.x`/`^4.x` conflict described
above; the plan itself is intentionally kept ready to go for whenever
mezzio-tooling's dependencies catch up.
