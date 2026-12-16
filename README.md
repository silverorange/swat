# Swat

Swat is a web application component toolkit.

Swat is an open-source [LGPL 2.1](https://www.gnu.org/licenses/old-licenses/lgpl-2.1.txt) web-application toolkit built using [PHP](https://www.php.net/). It is primarily developed and maintained by [silverorange](https://www.silverorange.com), but participation and contributions are welcome.

Swat is _not_ a full-stack web framework. Swat is an interface toolkit analogous to [Gtk](https://gtk.org/ Gtk), but for web applications instead of native applications. Read about [why Swat was created](https://github.com/silverorange/swat/wiki/History).

## Features

- object-oriented PHP 8 code
- simplifies the process of building and maintaining functional user interfaces for web applications
- generates standards-compliant XHTML output with flexible CSS hooks
- relies on CSS for layout and styling
- provides comprehensive and extensible error checking for forms

## Documentation

- [Simple Example](https://github.com/silverorange/swat/wiki/Simple-Example)

## Demo Application

Assuming you have PHP installed and in your `$PATH`, from the root of this repository, run:

```sh
composer install
php -S localhost:8888 -t demo/www
```

Then open http://localhost:8888/ in your browser.

## Installation

```sh
composer require silverorange/swat
```

## Development

All committed code should pass the following composer tests:

- PHP code-style checks: `composer run phpcs` (use `phpcs:fix` to fix any issues)
- Other formatting checks: `pnpm format` (use `pnpm format:fix` to fix any issues)
- Static analysis: `composer run phpstan`
- Unit and integration tests: see below

`composer run rector` will suggest some automated code improvements, but it is not part of the CI pipeline and won't be checked. You can run `composer run rector:fix` to automatically apply the changes it suggests, but this is not recommended. Rather, you should pick and choose any suggestions it makes.

## Testing

Install dependencies with `composer install`, then run the tests with Composer.

### Unit tests

Unit tests have no external requirements:

```sh
composer test:unit
```

(`composer test` is an alias for `composer test:unit`.)

### Integration tests

The SwatDB integration tests run against a real PostgreSQL database. The `compose.yaml` file in the root of this repository provides one using [Docker](https://www.docker.com/) (or [OrbStack](https://orbstack.dev/)). Start it, run the tests, and stop it with a single command:

```sh
composer test:integration
```

Or manage the database yourself:

```sh
composer db:up
./vendor/bin/phpunit --no-coverage --testsuite Integration
composer db:down
```

The database connection is set by the `SWATDB_TEST_DSN` environment variable, which defaults in `phpunit.dist.xml` to the database in `compose.yaml`. To use a different database, set `SWATDB_TEST_DSN` in your environment or copy `phpunit.dist.xml` to `phpunit.xml` and edit it.

> [!WARNING]
>
> The `swatdb_test` schema in the target database is dropped and recreated before every test. Use a throwaway database.

> [!NOTE]
>
> CI starts the `postgres:14` service container by pulling it anonymously from Docker Hub, which rate-limits anonymous pulls per IP address. The "PHP Tests" check occasionally fails before PHPUnit runs, with `429 Too Many Requests` in the log. That is not a code problem, so re-run the failed job. If it becomes frequent, the options are to authenticate the pull with `credentials:` on the service (a read-only Docker Hub token stored as a repository secret; secrets stay private in a public repository, but are not available to PRs from forks or, without a separate Dependabot secret, to Dependabot) or to switch the CI image to a mirror that has no limit, such as `public.ecr.aws/docker/library/postgres:14`.

### Code coverage

```sh
composer test:coverage
```

This runs both suites with coverage and writes the HTML report to `build/coverage`. Like `composer test:integration`, it starts the Docker database for the run and stops it afterwards. It uses [pcov](https://github.com/krakjoe/pcov) if it is installed (faster), and otherwise falls back to Xdebug.

To also serve the HTML report when the run finishes, use `composer test:coverage:serve`.

On pull requests, CI reports the coverage, and its change since the latest `master` build, in the job summary of the "PHP Tests" check.

### Writing tests

Every test class must declare what it covers, using PHPUnit attributes. `phpunit.dist.xml` sets `requireCoverageMetadata="true"`, so a test with no coverage target is reported as risky and its coverage can't be attributed.

```php
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;

#[CoversClass(SwatDBField::class)]
class SwatDBFieldTest extends TestCase {}

// or, when only some methods of a larger class are tested:
#[CoversMethod(SwatString::class, 'toList')]
class SwatStringTest extends TestCase {}
```

Use `#[CoversNothing]` for tests that deliberately contribute no coverage.
