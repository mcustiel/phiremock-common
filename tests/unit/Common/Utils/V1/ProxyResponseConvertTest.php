<?php

namespace Mcustiel\Phiremock\Tests\Unit\Common\Utils\V1;

use Mcustiel\Phiremock\Common\Utils\V1\ArrayToProxyResponseConverter;
use Mcustiel\Phiremock\Common\Utils\V1\Factory as V1Factory;
use Mcustiel\Phiremock\Common\Utils\V1\ProxyResponseToArrayConverter;
use Mcustiel\Phiremock\Domain\Conditions;
use Mcustiel\Phiremock\Domain\Expectation;
use Mcustiel\Phiremock\Domain\Http\Uri;
use Mcustiel\Phiremock\Domain\Options\Delay;
use Mcustiel\Phiremock\Domain\Options\ScenarioState;
use Mcustiel\Phiremock\Domain\ProxyResponse;
use Mcustiel\Phiremock\Domain\Version;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProxyResponseToArrayConverter::class)]
#[CoversClass(ArrayToProxyResponseConverter::class)]
class ProxyResponseConvertTest extends TestCase
{
    public function testStandaloneProxyResponseConverterRoundTrips(): void
    {
        $proxy = new ProxyResponse(new Uri('http://example.com/path'), new Delay(500));

        $asArray = (new ProxyResponseToArrayConverter())->convert($proxy);

        self::assertSame('http://example.com/path', $asArray['proxyTo']);
        self::assertSame(500, $asArray['delayMillis']);
        self::assertArrayNotHasKey('url', $asArray);

        $roundTripped = (new ArrayToProxyResponseConverter())->convert($asArray);

        self::assertInstanceOf(ProxyResponse::class, $roundTripped);
        self::assertSame('http://example.com/path', $roundTripped->getUri()->asString());
        self::assertSame(500, $roundTripped->getDelayMillis()->asInt());
    }

    public function testZeroDelaySurvivesRoundTrip(): void
    {
        $factory = new V1Factory();
        $expectation = new Expectation(
            new Conditions(),
            new ProxyResponse(new Uri('http://example.com/path'), new Delay(0)),
            null,
            null,
            new Version('1')
        );

        $asArray = $factory->createExpectationToArrayConverter()->convert($expectation);

        self::assertSame(0, $asArray['delayMillis']);

        $roundTripped = $factory->createArrayToExpectationConverter()->convert($asArray);

        self::assertTrue($roundTripped->getResponse()->hasDelayMillis());
        self::assertSame(0, $roundTripped->getResponse()->getDelayMillis()->asInt());
    }

    public function testProxyExpectationRoundTripPreservesDelayAndScenarioState(): void
    {
        $factory = new V1Factory();
        $expectation = new Expectation(
            new Conditions(),
            new ProxyResponse(
                new Uri('http://example.com/path'),
                new Delay(500),
                new ScenarioState('next-state')
            ),
            null,
            null,
            new Version('1')
        );

        $asArray = $factory->createExpectationToArrayConverter()->convert($expectation);

        self::assertNull($asArray['response']);
        self::assertSame('http://example.com/path', $asArray['proxyTo']);
        self::assertSame(500, $asArray['delayMillis']);

        $roundTripped = $factory->createArrayToExpectationConverter()->convert($asArray);

        self::assertInstanceOf(ProxyResponse::class, $roundTripped->getResponse());
        $response = $roundTripped->getResponse();
        self::assertSame('http://example.com/path', $response->getUri()->asString());
        self::assertSame(500, $response->getDelayMillis()->asInt());
        self::assertSame('next-state', $response->getNewScenarioState()->asString());
    }
}
