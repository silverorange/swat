# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

Swat is a PHP 8.2+ web UI toolkit (LGPL), not a full-stack framework. It builds forms and tables from a widget tree. Three source directories make up the library: `Swat/` (widgets and UI), `SwatDB/` (database layer on MDB2/PostgreSQL) and `SwatI18N/` (locale, number and currency formatting). `demo/` is a runnable example app (`php -S localhost:8888 -t demo/www`).

## Commands

```sh
composer test                      # unit tests only (alias for test:unit)
composer test:integration          # start compose Postgres, run Integration suite, stop it
composer test:coverage             # both suites with coverage (starts/stops Postgres), HTML report in build/coverage
composer test:coverage:serve       # same, then serves the report with npx serve
composer phpstan                   # static analysis
composer phpcs / phpcs:fix         # php-cs-fixer check / fix
pnpm format / format:fix           # prettier for non-PHP files (md, js, css, yaml, xml)
composer rector                    # suggestions only, not in CI; don't run rector:fix wholesale
```

Run a single test or class:

```sh
./vendor/bin/phpunit --no-coverage --filter SwatStringTest
./vendor/bin/phpunit --no-coverage tests/unit/Swat/SwatStringTest.php
```

CI (`.github/workflows/pull-requests.yml`) runs phpcs, phpstan, prettier and the tests on PRs to `master`.

## Before committing

- Run `composer phpcs:fix`, then re-run phpunit/phpstan if it changed anything. Docblock edits made for PHPStan tend to leave phpdoc alignment wrong, and CI runs `phpcs:ci`.
- Run `pnpm format:fix` if you touched non-PHP files.
- PHPStan is being raised level by level (`phpstan.dist.neon` is at level 1, with a few higher-level checks switched on individually). Don't commit a level bump until that level is clean, and don't add `@phpstan-ignore` for errors that only appear at a higher level.

## Architecture

### No namespaces, no PSR-4.

Every class is global, one per file, in a file named after the class (`SwatButton.php`). Composer autoloads with a **classmap** over `Swat/`, `SwatDB/`, `SwatI18N/` and `tests/`, so after adding, renaming or moving a class run `composer dump-autoload`. Nearly everything descends from `SwatObject`.

### Widget tree (`Swat/`).

`SwatUIObject` → `SwatWidget` → `SwatControl` / `SwatInputControl` / `SwatContainer` and so on. A page builds a tree of widgets and drives it through a fixed lifecycle: `init()`, then `process()` (read submitted form data and validate), then `display()` (emit XHTML). Widgets also report the CSS and JS they need through `getHtmlHeadEntrySet()` and `addStyleSheet()` / `addJavaScript()`. Tables use the `SwatTableView` / `SwatTableViewColumn` / cell-renderer / `SwatTableModel` family.

### SwatML UI files.

`SwatUI` builds a widget tree from an XML UI file, validated against `system/swatml.rng` (and `www/swatml1.dtd`). It maps class-name prefixes to include paths, so other packages register their own widget prefixes with it. See `demo/include/ui-objects` and `demo/include/demos` for working examples.

- **Static assets.** CSS, JS and images live in `www/` and `resources/`. Their dependencies are declared for the `silverorange/concentrate` build tool in `dependencies/swat.yaml` and `dependencies/swat-yui.yaml`. When adding a widget that needs a new asset, register it there and follow how existing widgets reference it.

### Database layer (`SwatDB/`)

`SwatDB` is a static helper facade over an MDB2 connection. Models extend `SwatDBDataObject` (a row, with save/delete/flush/marshal behaviour via the `SwatDBRecordable`, `SwatDBMarshallable` and `SwatDBFlushable` interfaces). Collections extend `SwatDBRecordsetWrapper`, which is a generic collection of rows. `SwatDBClassMap` maps classes to wrapper and data-object types. The MDB2 dependency is slated to be replaced by PDO.

### Localization

Translations are in `po/` (source) and `locale/` (compiled). `SwatI18N*` classes handle locale-aware formatting.

### Other conventions

- **Vim fold markers are an old convention.** Remove them from any file you touch, and never add them, even where the surrounding code is full of them. In PHP that means the `// {{{ protected function foo()` and `// }}}` lines around methods; drop them outright, since they only repeat the signature, and let `composer phpcs:fix` close up the blank lines. In Swat UI XML, keep each section's name (if it exists) as a plain comment (`<!-- {{{ Items -->` becomes `<!-- Items -->`) and drop the `<!-- }}} -->` closers.
- **Markdown uses unwrapped paragraphs.** Write each paragraph as a single long line, don't hard-wrap at 80 columns. Prettier enforces this for `*.md` (`proseWrap: 'never'`), so `pnpm format:fix` will unwrap any wrapped prose.
- **PHP named arguments.** Name the arguments of a method call that passes three or more, or two of the same type, e.g.:
  ```php
  $this->doSomething(kind: 'type', title: $title, list_id: $list_id);
  SomeClass::removePrefix(path: $key, prefix: $root);
  ```
  A call that passes one argument, or two of different types, is written positionally. Arguments that fill a variadic parameter cannot be named, so they stay positional. This applies only to calls you are writing or already changing. Don't go back and convert existing calls elsewhere just to satisfy the rule, and don't flag unchanged code for it in reviews.
- **Nullable types use the `?` shorthand.** In native types and in docblocks, write `?string`, `?array<string, mixed>` and `?object`, not `string|null`. A union of several types plus null stays a union (`int|string|null`), as does anything else that isn't a single type and null. This applies only to types you are writing or already changing. Don't go back and convert existing types elsewhere just to satisfy the rule, and don't flag unchanged code for it in reviews.

## Testing

- Suites are `tests/unit` and `tests/integration` (PHPUnit `Unit` and `Integration`). Fixtures are in `tests/fixtures/SwatDB`.
- Integration tests need Docker or OrbStack running for the `compose.yaml` Postgres. **If Docker isn't running, stop and ask the user to start it.** Don't use a nix, Homebrew or other ad-hoc Postgres.
- `SWATDB_TEST_DSN` (an MDB2-style DSN) defaults in `phpunit.dist.xml` to the compose database. A real environment variable overrides it, or copy the file to `phpunit.xml` (git-ignored). A missing database fails the run; it doesn't skip.
- Each integration test **drops and recreates the `swatdb_test` schema**. Never point the DSN at a database with real data.
- **Every test class needs coverage metadata.** `phpunit.dist.xml` sets `requireCoverageMetadata="true"`, so a test with no coverage target is reported as risky ("does not define a code coverage target"). Risky tests don't currently fail the run, so check the output rather than relying on the exit code. Use PHPUnit attributes (not `@covers` annotations):
  - `#[CoversClass(SwatDBField::class)]` on the test class, one per class under test, when the tests exercise the class broadly.
  - `#[CoversMethod(SwatString::class, 'toList')]` when the tests target specific methods of a larger class. List every method the tests call.
  - `#[CoversNothing]` only for tests that deliberately contribute no coverage.
  - `#[UsesClass(...)]` for helper classes the test runs but doesn't target. It's only needed if `beStrictAboutCoverageMetadata` is turned on, which it isn't yet.
- Tests tagged `#[Group('mdb2')]` assert MDB2-specific behaviour and are expected to be rewritten when MDB2 is replaced by PDO. `SwatDBIntegrationTestCase::connect()` is the single seam to change for that swap.
