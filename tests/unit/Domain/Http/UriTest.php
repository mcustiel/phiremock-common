<?php

namespace Mcustiel\Phiremock\Tests\Unit\Domain\Http;

use Mcustiel\Phiremock\Domain\Http\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Uri::class)]
class UriTest extends TestCase
{
    public function testAcceptsAValidUri(): void
    {
        self::assertSame('http://example.com/path', (new Uri('http://example.com/path'))->asString());
    }

    public function testRejectsAnInvalidUri(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Uri('not a uri');
    }

    public function testEquals(): void
    {
        self::assertTrue((new Uri('http://example.com'))->equals(new Uri('http://example.com')));
        self::assertFalse((new Uri('http://example.com'))->equals(new Uri('http://example.org')));
    }
}
