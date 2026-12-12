<?php

namespace Mcustiel\Phiremock\Tests\Unit\Common\Utils\V1;

use Mcustiel\Phiremock\Common\Utils\V1\Factory as V1Factory;
use Mcustiel\Phiremock\Common\Utils\V2\ArrayToHttpResponseConverter as V2ArrayToHttpResponseConverter;
use Mcustiel\Phiremock\Common\Utils\V2\Factory as V2Factory;
use Mcustiel\Phiremock\Domain\HttpResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(V1Factory::class)]
class ArrayToResponseConverterTest extends TestCase
{
    public function testAcceptsIntegerDelayAndPriority(): void
    {
        $expectation = (new V1Factory())->createArrayToExpectationConverter()->convert([
            'request' => ['method' => 'GET'],
            'response' => ['statusCode' => 200, 'delayMillis' => 1000],
            'priority' => 3,
        ]);

        self::assertInstanceOf(HttpResponse::class, $expectation->getResponse());
        self::assertSame(1000, $expectation->getResponse()->getDelayMillis()->asInt());
        self::assertSame(3, $expectation->getPriority()->asInt());
    }

    public function testRejectsANonIntegerDelay(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Delay must be an integer');

        (new V1Factory())->createArrayToExpectationConverter()->convert([
            'request' => ['method' => 'GET'],
            'response' => ['statusCode' => 200, 'delayMillis' => '1000'],
        ]);
    }

    public function testRejectsANonIntegerPriority(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Priority must be an integer');

        (new V1Factory())->createArrayToExpectationConverter()->convert([
            'request' => ['method' => 'GET'],
            'response' => ['statusCode' => 200],
            'priority' => '3',
        ]);
    }

    public function testV2RejectsANonIntegerDelay(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Delay must be an integer');

        (new V2ArrayToHttpResponseConverter())->convert([
            'response' => [],
            'delayMillis' => '1000',
        ]);
    }

    public function testV2RejectsANonIntegerPriority(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Priority must be an integer');

        (new V2Factory())->createArrayToExpectationConverter()->convert([
            'version' => '2',
            'on' => [],
            'then' => ['response' => []],
            'priority' => '3',
        ]);
    }

    public function testExplicitZeroDelayIsPreservedByV1(): void
    {
        $expectation = (new V1Factory())->createArrayToExpectationConverter()->convert([
            'request' => ['method' => 'GET'],
            'response' => ['statusCode' => 200, 'delayMillis' => 0],
        ]);

        self::assertTrue($expectation->getResponse()->hasDelayMillis());
        self::assertSame(0, $expectation->getResponse()->getDelayMillis()->asInt());
    }

    public function testExplicitZeroDelayIsPreservedByV2(): void
    {
        $response = (new V2ArrayToHttpResponseConverter())->convert([
            'response' => [],
            'delayMillis' => 0,
        ]);

        self::assertInstanceOf(HttpResponse::class, $response);
        self::assertTrue($response->hasDelayMillis());
        self::assertSame(0, $response->getDelayMillis()->asInt());
    }
}
