<?php

namespace Mcustiel\Phiremock\Tests\Unit\Common;

use Mcustiel\Phiremock\Common\StringStream;
use Mcustiel\Phiremock\Domain\Http\Body;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(StringStream::class)]
class StringStreamTest extends TestCase
{
    public function testContentsAreReadableFromTheBeginning(): void
    {
        $stream = new StringStream('hello');

        self::assertSame('hello', $stream->getContents());
        self::assertSame('hello', (string) $stream);
    }

    public function testBodyStreamIsReadableFromTheBeginning(): void
    {
        self::assertSame('hello', (new Body('hello'))->asStream()->getContents());
    }
}
