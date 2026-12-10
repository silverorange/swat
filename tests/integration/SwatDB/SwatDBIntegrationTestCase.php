<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Base class for SwatDB tests that need a real PostgreSQL database.
 *
 * These tests are meant to survive replacing MDB2 with another database
 * layer (e.g. PDO). To make that possible:
 *
 *  - {@link self::connect()} is the ONLY place that knows how to create the
 *    connection handed to SwatDB. Swapping the database layer should only
 *    require changing that method (and the type of {@link self::$db}).
 *  - Fixtures are created and results are verified through a separate,
 *    native PDO connection ({@link self::$pdo}), so the assertions do not
 *    depend on the code under test.
 *  - Tests that assert on MDB2-specific API (result objects, MDB2 error
 *    codes, PEAR_Error, MDB2 options) are tagged with the "mdb2" group so
 *    they can be found and rewritten when the layer changes.
 *
 * These tests need a PostgreSQL database. The compose.yaml in the project
 * root provides a suitable PostgreSQL 14 one, and phpunit.dist.xml defaults
 * SWATDB_TEST_DSN (an MDB2-style DSN) to point at it:
 *
 *     docker compose up -d --wait
 *     composer test:integration
 *
 * To use a different database, set SWATDB_TEST_DSN in the environment or in
 * a local phpunit.xml.
 *
 * WARNING: the "swatdb_test" schema in that database is dropped and
 * recreated before every test. Use a throwaway database.
 *
 * @internal
 */
abstract class SwatDBIntegrationTestCase extends TestCase
{
    protected const SCHEMA = 'swatdb_test';

    /**
     * The connection under test.
     */
    protected MDB2_Driver_Common $db;

    /**
     * Independent connection used for fixtures and verification.
     */
    protected PDO $pdo;

    protected function setUp(): void
    {
        $dsn = self::getDsn();

        $this->pdo = self::createPdo($dsn);
        $this->createSchema();
        $this->db = $this->connect($dsn);
    }

    protected function tearDown(): void
    {
        SwatDB::setDebug(false);

        if (isset($this->db)) {
            $this->db->disconnect();
        }
    }

    /**
     * Creates the connection that is passed to SwatDB.
     *
     * Mirrors the set-up done by SiteDatabaseModule so the tests characterise
     * what applications actually get: MDB2 defaults with the
     * empty-string-to-null conversion turned off.
     */
    protected function connect(string $dsn): MDB2_Driver_Common
    {
        $db = SwatDB::connect($dsn);

        $db->options['portability'] ^= MDB2_PORTABILITY_EMPTY_TO_NULL;

        SwatDB::exec($db, 'set search_path to ' . self::SCHEMA);

        return $db;
    }

    /**
     * Whether the connection under test has an open transaction.
     */
    protected function inTransaction(): bool
    {
        return (bool) $this->db->inTransaction();
    }

    // {{{ fixture schema

    protected function createSchema(): void
    {
        $schema = self::SCHEMA;

        $this->pdo->exec(<<<SQL
            drop schema if exists {$schema} cascade;
            create schema {$schema};
            set search_path to {$schema};

            create type product_status as enum ('draft', 'published', 'archived');

            create table category (
                id serial primary key,
                title varchar(255) not null,
                displayorder integer not null default 0,
                parent integer references category(id) on delete cascade
            );

            create table product (
                id serial primary key,
                title varchar(255),
                category integer references category(id) on delete set null,
                price numeric(10, 2),
                enabled boolean not null default true,
                createdate timestamp,
                weight double precision,
                sku varchar(50)
            );

            create table tag (
                id serial primary key,
                title varchar(255) not null
            );

            create table product_tag_binding (
                product integer not null references product(id) on delete cascade,
                tag integer not null references tag(id) on delete cascade,
                primary key (product, tag)
            );

            create table product_note (
                id serial primary key,
                product integer references product(id) on delete cascade,
                body text
            );

            create table enum_record (
                id serial primary key,
                status product_status
            );

            create table counter (
                id serial primary key
            );

            create function add_numbers(a integer, b integer)
                returns integer as \$\$ select a + b \$\$ language sql;

            create function get_products_in_category(category_id integer)
                returns setof product as \$\$
                    select * from product where category = category_id order by id
                \$\$ language sql;

            create function get_category_tree()
                returns table (id integer, title varchar, level integer) as \$\$
                    with recursive tree (id, title, level, path) as (
                        select id, title, 1, array[displayorder, id]
                        from category where parent is null
                        union all
                        select c.id, c.title, t.level + 1,
                            t.path || array[c.displayorder, c.id]
                        from category c inner join tree t on c.parent = t.id
                    )
                    select id, title, level from tree order by path
                \$\$ language sql;

            insert into category (id, title, displayorder, parent) values
                (1, 'Fruit', 2, null),
                (2, 'Vegetables', 1, null),
                (3, 'Citrus', 0, 1);

            insert into product
                (id, title, category, price, enabled, createdate, weight, sku)
            values
                (1, 'Apple', 1, 1.25, true, '2024-01-02 03:04:05', 0.2, 'APL'),
                (2, 'Banana', 1, 0.50, true, null, null, null),
                (3, 'Carrot', 2, 0.75, false, null, null, null),
                (4, 'Lemon', 3, 0.99, true, null, null, null),
                (5, 'Mystery', null, null, true, null, null, null);

            insert into tag (id, title) values
                (1, 'Red'), (2, 'Yellow'), (3, 'Organic');

            insert into product_tag_binding (product, tag) values
                (1, 1), (1, 3), (2, 2), (4, 2);

            insert into product_note (id, product, body) values
                (1, 1, 'crisp'), (2, 1, 'sweet'), (3, 3, 'orange');

            insert into enum_record (id, status) values
                (1, 'draft'), (2, 'published'), (3, null);

            select setval(pg_get_serial_sequence('category', 'id'), 3);
            select setval(pg_get_serial_sequence('product', 'id'), 5);
            select setval(pg_get_serial_sequence('tag', 'id'), 3);
            select setval(pg_get_serial_sequence('product_note', 'id'), 3);
            select setval(pg_get_serial_sequence('enum_record', 'id'), 3);
            SQL);
    }

    // }}}
    // {{{ verification helpers (independent of the code under test)

    /**
     * @return list<array<string, mixed>>
     */
    protected function fetchAll(string $sql, array $params = []): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return ?array<string, mixed>
     */
    protected function fetchRow(string $sql, array $params = []): ?array
    {
        $rows = $this->fetchAll($sql, $params);

        return $rows[0] ?? null;
    }

    protected function fetchValue(string $sql, array $params = []): mixed
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $value = $statement->fetchColumn();

        return $value === false ? null : $value;
    }

    /**
     * @return list<mixed>
     */
    protected function fetchColumn(string $sql, array $params = []): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    protected function countRows(string $table, string $where = 'true'): int
    {
        return (int) $this->fetchValue(
            sprintf('select count(*) from %s where %s', $table, $where),
        );
    }

    // }}}
    // {{{ connection helpers

    private static function getDsn(): string
    {
        $dsn = getenv('SWATDB_TEST_DSN');

        if (!is_string($dsn) || $dsn === '') {
            throw new RuntimeException(
                'SWATDB_TEST_DSN is not set; see phpunit.dist.xml.',
            );
        }

        return $dsn;
    }

    /**
     * Builds a native PDO connection from an MDB2-style DSN.
     */
    private static function createPdo(string $dsn): PDO
    {
        $parts = parse_url($dsn);

        if ($parts === false || !isset($parts['host'], $parts['path'])) {
            throw new InvalidArgumentException(
                'SWATDB_TEST_DSN must look like pgsql://user:pass@host:port/dbname',
            );
        }

        $pdo_dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            $parts['host'],
            $parts['port'] ?? 5432,
            ltrim($parts['path'], '/'),
        );

        $pdo = new PDO(
            $pdo_dsn,
            isset($parts['user']) ? urldecode($parts['user']) : null,
            isset($parts['pass']) ? urldecode($parts['pass']) : null,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ],
        );

        $pdo->exec('set client_min_messages to warning');

        return $pdo;
    }

    // }}}
}
