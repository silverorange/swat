<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * Mapping of database enum columns to PHP enums with SwatDBEnumMapper.
 *
 * SwatDBEnumMapper::initialize() and handle() are written against MDB2's
 * custom datatype callbacks, so the API under test here is MDB2-specific.
 * The behaviour (enum columns come back as PHP enums, PHP enums can be
 * quoted with the "enum" type and saved by data-objects) is what a
 * replacement needs to keep.
 *
 * @internal
 */
#[CoversClass(SwatDBEnumMapper::class)]
#[Group('database')]
class SwatDBEnumMapperTest extends SwatDBIntegrationTestCase
{
    protected function tearDown(): void
    {
        SwatDBEnumMapper::setMap([]);

        parent::tearDown();
    }

    #[Test]
    public function enumColumnsAreReturnedAsBackedEnums(): void
    {
        $this->initializeMapper(SwatDBTestStatus::class);

        $rs = SwatDB::query($this->db, 'select * from enum_record order by id');

        $this->assertSame(
            [SwatDBTestStatus::DRAFT, SwatDBTestStatus::PUBLISHED, null],
            $rs->getPropertyValues('status'),
        );
    }

    #[Test]
    public function enumColumnsAreReturnedAsUnitEnums(): void
    {
        $this->initializeMapper(SwatDBTestUnitStatus::class);

        $this->assertSame(
            SwatDBTestUnitStatus::published,
            SwatDB::queryOne($this->db, 'select status from enum_record where id = 2'),
        );
    }

    #[Test]
    public function queryRowReturnsEnums(): void
    {
        $this->initializeMapper(SwatDBTestStatus::class);

        $row = SwatDB::queryRow($this->db, 'select * from enum_record where id = 1');

        $this->assertSame(SwatDBTestStatus::DRAFT, $row->status);
    }

    #[Test]
    public function enumColumnsAreStringsWhenQueriedAsText(): void
    {
        $this->assertSame(
            'published',
            SwatDB::queryOne($this->db, 'select status from enum_record where id = 2', 'text'),
        );
    }

    #[Test]
    #[Group('mdb2')]
    public function unmappedEnumColumnsCannotBeAutoTyped(): void
    {
        // MDB2 does not know the native "product_status" type. A replacement
        // layer would probably return a string here instead.
        $this->expectException(SwatDBException::class);

        SwatDB::queryOne($this->db, 'select status from enum_record where id = 2');
    }

    #[Test]
    public function backedEnumIsQuotedUsingValue(): void
    {
        $this->initializeMapper(SwatDBTestStatus::class);

        $this->assertSame("'archived'", $this->db->quote(SwatDBTestStatus::ARCHIVED, 'enum'));
    }

    #[Test]
    public function unitEnumIsQuotedUsingName(): void
    {
        $this->initializeMapper(SwatDBTestUnitStatus::class);

        $this->assertSame("'archived'", $this->db->quote(SwatDBTestUnitStatus::archived, 'enum'));
    }

    #[Test]
    public function quotedEnumIsUsableInQueries(): void
    {
        $this->initializeMapper(SwatDBTestStatus::class);

        SwatDB::exec(
            $this->db,
            sprintf(
                'update enum_record set status = %s where id = 1',
                $this->db->quote(SwatDBTestStatus::ARCHIVED, 'enum'),
            ),
        );

        $this->assertSame('archived', $this->fetchValue('select status from enum_record where id = 1'));
    }

    #[Test]
    public function swatDbHelpersAcceptEnumFieldType(): void
    {
        $this->initializeMapper(SwatDBTestStatus::class);

        SwatDB::updateRow(
            $this->db,
            'enum_record',
            ['enum:status'],
            ['status' => SwatDBTestStatus::PUBLISHED],
            'id',
            3,
        );
        SwatDB::insertRow(
            $this->db,
            'enum_record',
            ['enum:status'],
            ['status' => SwatDBTestStatus::ARCHIVED],
        );

        $this->assertSame(
            ['published', 'archived'],
            $this->fetchColumn('select status from enum_record where id >= 3 order by id'),
        );
    }

    #[Test]
    public function dataObjectLoadsAndSavesEnums(): void
    {
        $this->initializeMapper(SwatDBTestStatus::class);

        $record = new SwatDBTestEnumRecord();
        $record->setDatabase($this->db);
        $record->load(1);

        $this->assertSame(SwatDBTestStatus::DRAFT, $record->status);
        $this->assertFalse($record->isModified());

        $record->status = SwatDBTestStatus::ARCHIVED;
        $record->save();

        $this->assertSame('archived', $this->fetchValue('select status from enum_record where id = 1'));

        $new_record = new SwatDBTestEnumRecord();
        $new_record->setDatabase($this->db);
        $new_record->status = SwatDBTestStatus::PUBLISHED;
        $new_record->save();

        $this->assertSame(
            'published',
            $this->fetchValue('select status from enum_record where id = ?', [$new_record->id]),
        );
    }

    #[Test]
    public function unknownBackedValueThrows(): void
    {
        $this->initializeMapper(SwatDBTestPartialStatus::class);
        $this->pdo->exec("update enum_record set status = 'archived' where id = 1");

        $this->expectException(SwatDBException::class);
        $this->expectExceptionMessage('Can not create a backed enum instance');

        SwatDB::queryOne($this->db, 'select status from enum_record where id = 1');
    }

    #[Test]
    public function unknownUnitCaseThrows(): void
    {
        $this->initializeMapper(SwatDBTestUnitStatus::class);
        $this->pdo->exec('alter type product_status add value \'deleted\'');
        $this->pdo->exec("update enum_record set status = 'deleted' where id = 1");

        $this->expectException(SwatDBException::class);
        $this->expectExceptionMessage('Can not create a unit enum instance');

        SwatDB::queryOne($this->db, 'select status from enum_record where id = 1');
    }

    #[Test]
    public function mappingToNonEnumClassThrows(): void
    {
        $this->initializeMapper(stdClass::class);

        $this->expectException(SwatDBException::class);
        $this->expectExceptionMessage('does not appear to be a PHP enum');

        SwatDB::queryOne($this->db, 'select status from enum_record where id = 1');
    }

    #[Test]
    #[Group('mdb2')]
    public function handleRejectsUnsupportedMethods(): void
    {
        $this->expectException(SwatDBException::class);

        SwatDBEnumMapper::handle($this->db, 'unsupported', []);
    }

    #[Test]
    #[Group('mdb2')]
    public function initializeConfiguresMdb2DatatypeOptions(): void
    {
        $this->initializeMapper(SwatDBTestStatus::class);

        $this->assertSame(
            ['product_status' => SwatDBTestStatus::class, 'enum' => 'enum'],
            $this->db->getOption('datatype_map'),
        );
        $this->assertSame(
            [SwatDBTestStatus::class, 'enum'],
            array_keys($this->db->getOption('datatype_map_callback')),
        );
        $this->assertSame(
            ['product_status'],
            array_keys($this->db->getOption('nativetype_map_callback')),
        );
    }

    /**
     * @param class-string $class
     */
    private function initializeMapper(string $class): void
    {
        SwatDBEnumMapper::initialize($this->db, ['product_status' => $class]);
    }
}
