<?php

namespace Mcustiel\Phiremock\Tests\Unit\Common\Utils\V1;

use Mcustiel\Phiremock\Common\Utils\V1\Factory as V1Factory;
use Mcustiel\Phiremock\Domain\HttpResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(V1Factory::class)]
class ArrayToResponseConverterTest extends TestCase
{
    #[DataProvider('numericProvider')]
    public function testDelayAndPriorityAcceptNumericValuesConsistently(int|string $delay, int|string $priority, int $expectedDelay, int $expectedPriority): void
    {
        $expectation = (new V1Factory())->createArrayToExpectationConverter()->convert([
            'request' => ['method' => 'GET'],
            'response' => ['statusCode' => 200, 'delayMillis' => $delay],
            'priority' => $priority,
        ]);

        self::assertInstanceOf(HttpResponse::class, $expectation->getResponse());
        self::assertSame($expectedDelay, $expectation->getResponse()->getDelayMillis()->asInt());
        self::assertSame($expectedPriority, $expectation->getPriority()->asInt());
    }

    /**
     * @return array<string, array{int|string, int|string, int, int}>
     */
    public static function numericProvider(): array
    {
        return [
            'integers' => [1000, 3, 1000, 3],
            'numeric strings' => ['1000', '3', 1000, 3],
        ];
    }
}
