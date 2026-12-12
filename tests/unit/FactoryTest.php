<?php

namespace Mcustiel\Phiremock\Tests\Unit;

use Mcustiel\Phiremock\Common\Utils\ArrayToExpectationConverterLocator;
use Mcustiel\Phiremock\Common\Utils\ExpectationToArrayConverterLocator;
use Mcustiel\Phiremock\Common\Utils\V1\Factory as FactoryV1;
use Mcustiel\Phiremock\Common\Utils\V2\Factory as FactoryV2;
use Mcustiel\Phiremock\Factory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
class FactoryTest extends TestCase
{
    /** @var Factory */
    private $factory;

    protected function setUp(): void
    {
        $this->factory = new Factory();
    }

    #[DataProvider('methodAndClassProvider')]
    public function testCreatesObjectsCorrectly($factoryMethod, $expectedClass): void
    {
        $this->assertInstanceOf($expectedClass, $this->factory->{$factoryMethod}());
    }

    public static function methodAndClassProvider(): array
    {
        return [
            'createV1UtilsFactory' => ['createV1UtilsFactory', FactoryV1::class],
            'createV2UtilsFactory' => ['createV2UtilsFactory', FactoryV2::class],
            'createExpectationToArrayConverterLocator' => ['createExpectationToArrayConverterLocator', ExpectationToArrayConverterLocator::class],
            'createArrayToExpectationConverterLocator' => ['createArrayToExpectationConverterLocator', ArrayToExpectationConverterLocator::class],
        ];
    }
}
