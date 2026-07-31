# Plan: MessageBus-driven DDL workflow (Create Table / Add Column / Constraints / Metadata)

## Decisions locked in via user answers
- Add-column UX: one column collected at a time via a confirm-loop ("Add another column? Y/n"), not a dynamic multi-row form.
- CreateTableCommand is a chained/orchestrated flow: prompts for table name (via normal Menu->CommandInputPrompter), then internally forces at least one column to be defined before the table is actually created, then loops "add another?".
- Constraints/Indexes: each gets its own dedicated console command (add-primary-key, add-unique, add-foreign-key, add-check, add-index), not one generic command.
- Metadata\Source used for BOTH: (a) new read-only describe/list commands, (b) validation inside write-side handlers (duplicate table/column checks, existence checks).
- Full scope now, phased implementation.

## Engineering decision (flagged to user, not yet re-confirmed)
- Recommend BATCHING: all columns (first + subsequent) are collected in-memory during the create-table loop, then ONE real `CREATE TABLE (...)` is issued with the full column list — rather than creating with 1 column then N `ALTER TABLE ADD COLUMN` calls. Simpler, one round trip, avoids partial-table state on failure. The standalone `db:table:add-column` command (using `AlterTable`) remains for adding columns to tables that already exist, and is reused code-wise (same InputDefinition/field set) by the create-table loop, just not the same message dispatch.

## Naming to avoid collisions
- Existing convention: `App\Query\ReadFileQuery` (message, Query-side) / `App\Console\ReadFileCommand` (Symfony CLI Command that dispatches it).
- New write-side MessageBus DTOs go in `App\Command\*` WITHOUT a "Command" suffix (e.g. `App\Command\CreateTable`, `App\Command\AddColumn`) to avoid clashing with the Symfony `App\Console\CreateTableCommand`/`App\Console\AddColumnCommand` classes (which DO keep the "Command" suffix, matching existing `ReadFileCommand`).
- New read-side DTOs keep the "Query" suffix per existing convention: `App\Query\ListTablesQuery`, `App\Query\DescribeTableQuery`.

## Already available (confirmed via research, no new wiring needed)
- `PhpDb\Adapter\AdapterInterface` — fully wired in container (`PhpDb\ConfigProvider`).
- `PhpDb\Metadata\MetadataInterface` — aliased to `PhpDb\Mysql\Metadata\Source` via `Container\MetadataInterfaceFactory` in `PhpDb\Mysql\ConfigProvider`. Handlers can just type-hint `MetadataInterface`.
- `Webware\MessageBus\Command\{CommandInterface, CommandResult}` and `Query\{QueryInterface, QueryResult}` — mirror shape, `MessageStatus::Success|Failure`.
- `CommandInputPrompter` already handles Argument/Option/Flag fields generically from any `Command::getNativeDefinition()` — reused as-is for every new command.

## PhpDb API surface to use (from research)
- `PhpDb\Sql\Ddl\CreateTable::addColumn(ColumnInterface)`, `addConstraint(ConstraintInterface)`.
- `PhpDb\Sql\Ddl\AlterTable::addColumn()`, `addConstraint()`, `dropColumn()`, `dropConstraint()`, `dropIndex()`.
- Column classes: `Column`(base, ctor `(name, nullable, default, options)`), `AbstractLengthColumn`(+length), `AbstractPrecisionColumn`(+digits,decimal) — concrete: Integer, BigInteger, SmallInteger, Varchar, Text, Boolean, Decimal, Datetime, Date, Timestamp, Json (v1 supported subset).
- Constraints: `PrimaryKey(columns?, name?)`, `UniqueKey(columns?, name?)`, `ForeignKey(name, columns, referenceTable, referenceColumn, onDeleteRule?, onUpdateRule?)`, `Check(expression, name?)`.
- Index: `Index(columns, name?, lengths=[])`, `->setType('BTREE'|'HASH')`.
- Execution: `$sql = new PhpDb\Sql\Sql($adapter); $adapter->query($sql->buildSqlString($ddlObject), AdapterInterface::QUERY_MODE_EXECUTE);`
- Metadata: `MetadataInterface::getTableNames()`, `getTable()`, `getColumnNames()`, `getColumns()`, `getConstraints()`.

## Phases

### Phase 0a — persist this plan to the repo (do this FIRST when implementation starts)
1. Write this entire plan document to `docs/ddl-workflow-plan.md` in the repo (verbatim copy of this session-memory plan, so it's version-controlled and not just in ephemeral session memory).

### Phase 0 — shared building blocks
1. `src/Command/ColumnDefinition.php` — readonly DTO: name, type (string key), length?, precision?, scale?, nullable, default?, autoIncrement.
2. `src/CommandHandler/Ddl/ColumnTypeFactory.php` — single `create(ColumnDefinition): ColumnInterface` match-based factory (integer/big_integer/small_integer/varchar/text/boolean/decimal/datetime/date/timestamp/json). One source of truth, used by CreateTableHandler + AddColumnHandler.
3. `src/Console/Prompt/CommandInputPrompter.php` changes:
   - Add `presetValues: array<string, string|bool> = []` param to `prompt()` — fields whose name is present are skipped from the interactive loop and injected directly into the final ArrayInput. Needed so CreateTableCommand's internal add-column loop doesn't re-ask for `table`.
   - Add `confirm(string $message, bool $default = true): bool` — small dedicated Yes/No Terminal\Application loop (y/n/enter/esc), used for "Add another column?".
4. `src/Container/DdlCommandHandlerFactory.php` — shared factory: `new $requestedName($container->get(AdapterInterface::class), $container->get(MetadataInterface::class))`. Used for all Command-side DDL handlers (Phase 1 & 2).
5. `src/Container/MetadataQueryHandlerFactory.php` — shared factory: `new $requestedName($container->get(MetadataInterface::class))`. Used for the two Query handlers (Phase 3).
6. `src/Container/SimpleBusCommandFactory.php` — shared factory: `new $requestedName($container->get(MessageBusInterface::class))`. Used for every new plain Console command except CreateTableCommand.

### Phase 1 — Create Table + Add Column (core chained workflow), *depends on Phase 0*
1. `src/Command/CreateTable.php` — readonly DTO: `tableName`, `list<ColumnDefinition> $columns`, `engine?`, `charset?`, `ifNotExists`.
2. `src/Command/AddColumn.php` — readonly DTO: `tableName`, `ColumnDefinition $column`.
3. `src/CommandHandler/CreateTableHandler.php` — validates table doesn't already exist (`MetadataInterface::getTableNames()`), builds `CreateTable` Ddl + columns via `ColumnTypeFactory`, executes, returns `CommandResult`.
4. `src/CommandHandler/AddColumnHandler.php` — validates table exists and column doesn't already exist (`getColumnNames()`), builds `AlterTable::addColumn()`, executes, returns `CommandResult`.
5. `src/Console/AddColumnCommand.php` (`db:table:add-column`) — args/options: `table` (arg), `--type`, `--length`, `--precision`, `--scale`, `--nullable` (flag), `--default`, `--auto-increment` (flag). Dispatches `App\Command\AddColumn` via bus. Standalone-usable from the menu against any existing table.
6. `src/Console/CreateTableCommand.php` (`db:table:create`) — args/options: `table` (arg), `--engine` (default InnoDB), `--charset` (default utf8mb4), `--if-not-exists` (flag). Constructor injects `MessageBusInterface` + the already-registered `AddColumnCommand` instance. `execute()`:
   - Print notice: a table must have at least one column.
   - Loop: `$columnInput = $prompter->prompt($addColumnCommand, presetValues: ['table' => $tableName]); if null -> cancel table creation entirely.` Build `ColumnDefinition` from the returned input, collect into `$columns[]`. Then `$prompter->confirm('Add another column?', default: false)` — loop while true.
   - Dispatch single `App\Command\CreateTable($tableName, $columns, $engine, $charset, $ifNotExists)` via bus. Report success/failure.
7. `src/Console/Container/CreateTableCommandFactory.php` — dedicated factory (needs both bus + AddColumnCommand instance).
8. Wire into `src/ConfigProvider.php`: `getCommandMap()` += CreateTable/AddColumn entries, `getConsoleConfig()['commands']` += `db:table:create`, `db:table:add-column`, `getDependencies()['factories']` += the two new console commands + two new handlers (via shared Phase-0 factories).

### Phase 2 — Constraints & Index commands, *depends on Phase 0, independent of Phase 1 internals (just needs an existing table)*
For each of: PrimaryKey, UniqueKey, ForeignKey, CheckConstraint, Index —
1. `src/Command/Add{X}.php` DTO.
2. `src/CommandHandler/Add{X}Handler.php` — validates table/columns exist (+ for ForeignKey, validates reference table/columns exist), builds `AlterTable::addConstraint(new {X}(...))`, executes, returns `CommandResult`.
3. `src/Console/Add{X}Command.php` (`db:table:add-primary-key` / `add-unique` / `add-foreign-key` / `add-check` / `add-index`) — field shapes:
   - PrimaryKey: table, `--columns` (comma-separated), `--name`?
   - UniqueKey: table, `--columns`, `--name`?
   - ForeignKey: table, `--name` (required), `--columns`, `--reference-table`, `--reference-columns`, `--on-delete`?, `--on-update`?
   - CheckConstraint: table, `--name`?, `--expression`
   - Index: table, `--columns`, `--name`?, `--type`? (BTREE/HASH)
4. Wire each into `ConfigProvider` (command_map, console.commands, factories via shared Phase-0 factories).

### Phase 3 — Metadata read-only commands, *depends on Phase 0*
1. `src/Query/ListTablesQuery.php` (`schema?`), `src/Query/DescribeTableQuery.php` (`table`, `schema?`).
2. `src/QueryHandler/ListTablesHandler.php` — `MetadataInterface::getTableNames($schema)`.
3. `src/QueryHandler/DescribeTableHandler.php` — `getTable()` + `getColumns()` + `getConstraints()`, assembled into an array (mirrors `ReadFileHandler`'s QueryResult shape).
4. `src/Console/ListTablesCommand.php` (`db:schema:tables`), `src/Console/DescribeTableCommand.php` (`db:table:describe`) — JSON_PRETTY_PRINT output like `ReadFileCommand`.
5. Wire into `ConfigProvider` (query_map, console.commands, factories via shared Phase-0 factories).

### Phase 4 — verification
1. `get_errors` across all new/changed files.
2. `php bin/console list` shows all new commands.
3. Ensure `docker-compose.yml` MySQL container is up (existing `config/autoload/mysql.local.php` targets it).
4. Manual TTY test via `composer app -- menu`: create a table with 2-3 columns of different types via the chained flow (including cancel-on-first-column and "add another = no" paths), then run each constraint/index command against it standalone, then `db:table:describe`/`db:schema:tables` to confirm, then negative tests (duplicate table, duplicate column, FK to nonexistent table) return clean Failure messages not crashes.

## Open follow-ups (explicitly out of scope for this plan, note only)
- `--type` option is free-text (no enum/choice widget in CommandInputPrompter yet) — invalid type name caught by ColumnTypeFactory returning/throwing, handler converts to Failure CommandResult. A future "Choice" FieldKind (cycle values with left/right) would improve UX.
- Only a subset of PhpDb column types supported initially (11 of ~17); rest can be added to ColumnTypeFactory's match later.
- `autoIncrement` option key name on Column's `$options` array needs confirming against `PhpDb\Mysql\Sql\Ddl\CreateTableDecorator` during implementation (not yet verified from docs).
