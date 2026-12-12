<?php

namespace Mcustiel\Phiremock\Tests\Unit;

use Mcustiel\Phiremock\Factory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
class ExampleConfigTest extends TestCase
{
    #[DataProvider('exampleProvider')]
    public function testShippedExampleConfigCanBeParsedAndSerialized(string $file, string $version): void
    {
        $path = \dirname(__DIR__, 2).'/'.$file;
        $config = json_decode((string) file_get_contents($path), true);

        $factory = new Factory();
        $expectation = $factory->createArrayToExpectationConverterLocator()
            ->locate($config)
            ->convert($config)
        ;

        self::assertSame($version, $expectation->getVersion()->asString());
        self::assertIsArray(
            $factory->createExpectationToArrayConverterLocator()
                ->locate($expectation)
                ->convert($expectation)
        );
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function exampleProvider(): array
    {
        return [
            'v1' => ['example-v1.json', '1'],
            'v2' => ['example-v2.json', '2'],
        ];
    }
}
