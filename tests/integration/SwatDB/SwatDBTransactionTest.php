<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * SwatDBTransaction, including nesting semantics.
 *
 * Nesting semantics: the outermost transaction is a real database
 * transaction and nested transactions are savepoints. Rolling back a nested
 * transaction only discards work done since it began; the outer transaction
 * carries on and can still be committed.
 *
 * @internal
 */
#[CoversClass(SwatDBTransaction::class)]
#[Group('database')]
class SwatDBTransactionTest extends SwatDBIntegrationTestCase
{
    #[Test]
    public function commitPersistsChanges(): void
    {
        $transaction = new SwatDBTransaction($this->db);
        SwatDB::exec($this->db, "insert into tag (title) values ('Green')");
        $transaction->commit();

        $this->assertSame(1, $this->countRows('tag', "title = 'Green'"));
    }

    #[Test]
    public function changesAreNotVisibleToOtherConnectionsBeforeCommit(): void
    {
        $transaction = new SwatDBTransaction($this->db);
        SwatDB::exec($this->db, "insert into tag (title) values ('Green')");

        $this->assertSame(0, $this->countRows('tag', "title = 'Green'"));
        $this->assertSame(
            1,
            SwatDB::queryOne($this->db, "select count(*) from tag where title = 'Green'"),
            'changes should be visible inside the transaction',
        );

        $transaction->commit();
    }

    #[Test]
    public function rollbackDiscardsChanges(): void
    {
        $transaction = new SwatDBTransaction($this->db);
        SwatDB::exec($this->db, "insert into tag (title) values ('Green')");
        $transaction->rollback();

        $this->assertSame(0, $this->countRows('tag', "title = 'Green'"));
        $this->assertSame(
            0,
            SwatDB::queryOne($this->db, "select count(*) from tag where title = 'Green'"),
        );
    }

    #[Test]
    public function transactionIsClosedAfterCommit(): void
    {
        $transaction = new SwatDBTransaction($this->db);
        $this->assertTrue($this->inTransaction());

        $transaction->commit();
        $this->assertFalse($this->inTransaction());
    }

    #[Test]
    public function transactionIsClosedAfterRollback(): void
    {
        $transaction = new SwatDBTransaction($this->db);
        $transaction->rollback();

        $this->assertFalse($this->inTransaction());
    }

    #[Test]
    public function nestedCommitsPersistChanges(): void
    {
        $outer = new SwatDBTransaction($this->db);
        SwatDB::exec($this->db, "insert into tag (title) values ('Outer')");

        $inner = new SwatDBTransaction($this->db);
        SwatDB::exec($this->db, "insert into tag (title) values ('Inner')");
        $inner->commit();

        // inner commit does not commit to the database
        $this->assertSame(0, $this->countRows('tag', "title in ('Outer', 'Inner')"));
        $this->assertTrue($this->inTransaction());

        $outer->commit();

        $this->assertSame(2, $this->countRows('tag', "title in ('Outer', 'Inner')"));
        $this->assertFalse($this->inTransaction());
    }

    #[Test]
    public function nestedRollbackOnlyDiscardsNestedChanges(): void
    {
        $outer = new SwatDBTransaction($this->db);
        SwatDB::exec($this->db, "insert into tag (title) values ('Outer')");

        $inner = new SwatDBTransaction($this->db);
        SwatDB::exec($this->db, "insert into tag (title) values ('Inner')");
        $inner->rollback();

        $this->assertTrue($this->inTransaction());

        $outer->commit();

        $this->assertSame(1, $this->countRows('tag', "title = 'Outer'"));
        $this->assertSame(0, $this->countRows('tag', "title = 'Inner'"));
        $this->assertFalse($this->inTransaction());
    }

    #[Test]
    public function outerRollbackDiscardsCommittedNestedTransaction(): void
    {
        $outer = new SwatDBTransaction($this->db);

        $inner = new SwatDBTransaction($this->db);
        SwatDB::exec($this->db, "insert into tag (title) values ('Inner')");
        $inner->commit();

        $outer->rollback();

        $this->assertSame(0, $this->countRows('tag', "title = 'Inner'"));
    }

    #[Test]
    public function nestedRollbackRecoversFromFailedStatement(): void
    {
        // the pattern used by SwatDB::insertRow(), SwatDBDataObject::save(),
        // etc.: a failure inside a nested transaction must not poison the
        // outer transaction
        $outer = new SwatDBTransaction($this->db);
        SwatDB::exec($this->db, "insert into tag (title) values ('Outer')");

        $inner = new SwatDBTransaction($this->db);

        try {
            SwatDB::exec($this->db, 'insert into product (id) values (1)');
            $this->fail('Expected SwatDBException');
        } catch (SwatDBException) {
            $inner->rollback();
        }

        SwatDB::exec($this->db, "insert into tag (title) values ('After')");
        $outer->commit();

        $this->assertSame(2, $this->countRows('tag', "title in ('Outer', 'After')"));
    }

    #[Test]
    public function swatDbHelpersJoinAnOpenTransaction(): void
    {
        $transaction = new SwatDBTransaction($this->db);

        SwatDB::insertRow($this->db, 'tag', ['title'], ['title' => 'Green']);
        SwatDB::updateBinding($this->db, 'product_tag_binding', 'product', 5, 'tag', [1], 'tag', 'id');

        $transaction->rollback();

        $this->assertSame(0, $this->countRows('tag', "title = 'Green'"));
        $this->assertSame(0, $this->countRows('product_tag_binding', 'product = 5'));
    }

    #[Test]
    public function connectionIsUsableAfterFailedStatementInRolledBackTransaction(): void
    {
        $transaction = new SwatDBTransaction($this->db);

        try {
            SwatDB::exec($this->db, 'insert into product (id) values (1)');
            $this->fail('Expected SwatDBException');
        } catch (SwatDBException) {
            $transaction->rollback();
        }

        $this->assertSame(5, SwatDB::queryOne($this->db, 'select count(*) from product'));
    }
}
