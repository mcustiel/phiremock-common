<?php

namespace Mcustiel\Phiremock\Tests\Unit\Domain\Http;

use Mcustiel\Phiremock\Domain\Http\FormFieldName;
use Mcustiel\Phiremock\Domain\Http\HeaderName;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HeaderName::class)]
#[CoversClass(FormFieldName::class)]
class HttpNameTest extends TestCase
{
    public function testHeaderNameRejectsAnEmptyNameWithAReadableMessage(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Header name can't be empty");

        new HeaderName('');
    }

    public function testFormFieldNameRejectsAnEmptyNameWithAReadableMessage(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Field name can't be empty");

        new FormFieldName('');
    }

    public function testEquals(): void
    {
        self::assertTrue((new HeaderName('Content-Type'))->equals(new HeaderName('Content-Type')));
        self::assertFalse((new HeaderName('Content-Type'))->equals(new HeaderName('Accept')));
        self::assertTrue((new FormFieldName('name'))->equals(new FormFieldName('name')));
        self::assertFalse((new FormFieldName('name'))->equals(new FormFieldName('other')));
    }
}
