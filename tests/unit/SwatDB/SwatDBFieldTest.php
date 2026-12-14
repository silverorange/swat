<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SwatDBField::class)]
class SwatDBFieldTest extends TestCase
{
    #[Test]
    public function parsesTypeAndName(): void
    {
        $field = new SwatDBField('boolean:enabled');

        $this->assertSame('enabled', $field->name);
        $this->assertSame('boolean', $field->type);
    }

    #[Test]
    public function defaultsToTextType(): void
    {
        $field = new SwatDBField('title');

        $this->assertSame('title', $field->name);
        $this->assertSame('text', $field->type);
    }

    #[Test]
    public function usesGivenDefaultType(): void
    {
        $field = new SwatDBField('id', 'integer');

        $this->assertSame('id', $field->name);
        $this->assertSame('integer', $field->type);
    }

    #[Test]
    public function explicitTypeOverridesDefaultType(): void
    {
        $this->assertSame('text', (new SwatDBField('text:id', 'integer'))->type);
    }

    #[Test]
    public function ignoresAnythingAfterSecondColon(): void
    {
        $field = new SwatDBField('date:createdate:extra');

        $this->assertSame('date', $field->type);
        $this->assertSame('createdate', $field->name);
    }

    #[Test]
    public function convertsToTypeAndNameString(): void
    {
        $this->assertSame('integer:id', (string) new SwatDBField('id', 'integer'));
        $this->assertSame('float:price', (string) new SwatDBField('float:price'));
    }
}
