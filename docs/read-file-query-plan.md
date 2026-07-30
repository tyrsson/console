# Plan: ReadFileQuery / ReadFileHandler First Run

Goal: exercise the MessageBus's `QueryHandlerInterface` support end-to-end for
the first time, using a simple, generic file-read query as the vehicle, then
wire it through a real Symfony Console command and an actually-usable Menu.

## Steps

1. **`ReadFileHandler`** ([src/QueryHandler/ReadFileHandler.php](../src/QueryHandler/ReadFileHandler.php))
   - Validate the query's `filePath` with `Psl\Filesystem` (`exists()`,
     `is_file()`, `is_readable()`) before attempting to read.
   - Read file contents with `Psl\File\read()`.
   - Decode and assert the JSON shape with `Psl\Type`
     (`Type\json_decoded(Type\dict(Type\string(), Type\mixed()))`).
   - Return a `Webware\MessageBus\Query\QueryResult` — `MessageStatus::Success`
     with the decoded array on success, `MessageStatus::Failure` with an error
     message string on any validation/read/decode failure.

2. **Mock fixture** — `data/fixtures/sample.json`, a small hand-written JSON
   object, used as the default argument value for the new CLI command and for
   manually exercising the handler.

3. **Symfony CLI command** — `App\Console\ReadFileCommand` (`file:read`):
   - Optional `path` argument, defaulting to `data/fixtures/sample.json`.
   - Constructed with `Webware\MessageBus\MessageBusInterface` (via a new
     `App\Console\Container\ReadFileCommandFactory`, since it now has a
     dependency and can no longer be an `invokable`).
   - Dispatches a `ReadFileQuery`, prints the decoded JSON (pretty-printed) on
     success, or the error message with a non-zero exit code on failure.

4. **Wire into `App\ConfigProvider`**:
   - `getQueryMap()`: `ReadFileQuery::class => ReadFileHandler::class`.
   - `getDependencies()`: `ReadFileHandler` as `invokable`; `ReadFileCommand`
     and (see step 5) `MenuCommand` as `factories`.
   - `getConsoleConfig()`: add `'file:read' => ReadFileCommand::class`.

5. **Make the Menu usable.** Currently `MenuState`/`MenuCommand` render a
   static, non-interactive list (per earlier discussion in this project —
   only `ctrl+c` does anything). This is expanded to:
   - `MenuState` holds the actual list of selectable items (derived from the
     `console.commands` config map, minus `menu` itself, plus a fixed `Quit`
     entry) and an `activated` field set when an item is chosen.
   - `MenuCommand` becomes a `factory`-built command (needs the container and
     the resolved `console.commands` map, via a new
     `App\Console\Container\MenuCommandFactory`), and registers `up`/`down`
     key handlers to move `selectedIndex`, and `enter` to record the
     activated command name and stop the TUI loop.
   - After `Application::run()` returns, `MenuCommand::execute()` resolves the
     activated command from the container (if any) and calls
     `$command->run(new ArrayInput([]), $output)`, so selecting `file:read`
     from the menu actually runs it.

This keeps the menu generic (driven by whatever's in `console.commands`)
rather than hard-coding `file:read` as a special case, so any future command
added to the config map shows up in the menu automatically.
