<?php

namespace Mcustiel\Phiremock\Tests\Unit\Common\Utils;

use Mcustiel\Phiremock\Common\Utils\BodyHelper;
use Mcustiel\Phiremock\Domain\BinaryInfo;
use Mcustiel\Phiremock\Domain\Http\BinaryBody;
use Mcustiel\Phiremock\Domain\Http\Body;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BodyHelper::class)]
class BodyHelperTest extends TestCase
{
    public function testCreatesATextBody(): void
    {
        $body = BodyHelper::getBodyObject('hello');

        self::assertInstanceOf(Body::class, $body);
        self::assertNotInstanceOf(BinaryBody::class, $body);
        self::assertTrue($body->isTextBody());
        self::assertSame('hello', $body->asString());
    }

    public function testDecodesANetworkSafeBinaryBody(): void
    {
        $binary = "\x00\x01\x02";
        $body = BodyHelper::getBodyObject(BinaryInfo::BINARY_BODY_PREFIX.base64_encode($binary));

        self::assertInstanceOf(BinaryBody::class, $body);
        self::assertFalse($body->isTextBody());
        self::assertSame(BinaryInfo::BINARY_BODY_PREFIX.base64_encode($binary), $body->asString());
    }

    public function testRejectsInvalidBase64(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        BodyHelper::getBodyObject(BinaryInfo::BINARY_BODY_PREFIX.'!!!!');
    }
}
