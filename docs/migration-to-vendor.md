# Migrating `webware/console` to a Vendored Dependency

Notes on what needs to change before this package can be required by another
project (i.e. run from `vendor/webware/console`) instead of being used as the
project root.

## 1. Expose the binary via Composer

Add a `bin` entry to [composer.json](../composer.json) so Composer symlinks
the script into the consuming project's `vendor/bin/`:

```json
"bin": ["bin/console"]
```

## 2. Fix the autoloader bootstrap in `bin/console`

[bin/console](../bin/console) currently assumes it *is* the project root:

```php
chdir(dirname(__DIR__));
require 'vendor/autoload.php';
```

That only works when this repo is the project root. Nested inside another
project's `vendor/webware/console/bin/`, there is no `vendor/autoload.php`
two levels up — the real autoloader lives 3 levels above `bin/`
(`vendor/webware/console/bin` → `vendor/webware/console` → `vendor/webware`
→ `vendor/autoload.php`). The bootstrap needs to check both locations:

```php
foreach (['/../vendor/autoload.php', '/../../../autoload.php'] as $path) {
    if (file_exists(__DIR__ . $path)) {
        require __DIR__ . $path;
        break;
    }
}
```

## 3. Stop relying on `chdir()` for config/container paths

[config/container.php](../config/container.php) and
[config/config.php](../config/config.php) use cwd-relative strings
(`'config/config.php'`, `'data/cache/config-cache.php'`). These need to
become `__DIR__`-based absolute paths, since the consuming project's cwd
won't be this package's directory.

## 4. Config delivery — handled separately

Config migration (switching to a `ConfigProvider` and wiring it up via
`laminas/laminas-component-installer` when the consuming project runs
`composer require`) is already planned and out of scope for this doc —
covered separately.
