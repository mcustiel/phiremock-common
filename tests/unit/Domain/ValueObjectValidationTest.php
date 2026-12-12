<?php

namespace Mcustiel\Phiremock\Tests\Unit\Domain;

use Mcustiel\Phiremock\Domain\Http\JsonPathName;
use Mcustiel\Phiremock\Domain\Http\StatusCode;
use Mcustiel\Phiremock\Domain\Http\Url;
use Mcustiel\Phiremock\Domain\Options\Delay;
use Mcustiel\Phiremock\Domain\Options\Priority;
use Mcustiel\Phiremock\Domain\Options\ScenarioName;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(StatusCode::class)]
#[CoversClass(Delay::class)]
#[CoversClass(Priority::class)]
#[CoversClass(Url::class)]
#[CoversClass(JsonPathName::class)]
#[CoversClass(ScenarioName::class)]
class ValueObjectValidationTest extends TestCase
{
    #[DataProvider('validStatusCodeProvider')]
    public function testAcceptsValidStatusCodes(int $code): void
    {
        self::assertSame($code, (new StatusCode($code))->asInt());
    }

    /**
     * @return array<string, array{int}>
     */
    public static function validStatusCodeProvider(): array
    {
        return [
            'lower bound' => [100],
            'upper bound' => [599],
            'ok' => [200],
        ];
    }

    #[DataProvider('invalidStatusCodeProvider')]
    public function testRejectsInvalidStatusCodes(int $code): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new StatusCode($code);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function invalidStatusCodeProvider(): array
    {
        return [
            'below lower bound' => [99],
            'upper bound' => [600],
        ];
    }

    public function testDelayRequiresANonNegativeInteger(): void
    {
        self::assertSame(0, (new Delay(0))->asInt());

        $this->expectException(\InvalidArgumentException::class);
        new Delay(-1);
    }

    public function testPriorityRequiresANonNegativeInteger(): void
    {
        self::assertSame(0, (new Priority(0))->asInt());

        $this->expectException(\InvalidArgumentException::class);
        new Priority(-1);
    }

    public function testUrlAcceptsAPathAndRejectsOtherInput(): void
    {
        self::assertSame('/some/path?q=1', (new Url('/some/path?q=1'))->asString());

        $this->expectException(\InvalidArgumentException::class);
        new Url('no-leading-slash');
    }

    public function testJsonPathNameRejectsAnEmptyPath(): void
    {
        self::assertSame('$.name', (new JsonPathName('$.name'))->asString());

        $this->expectException(\InvalidArgumentException::class);
        new JsonPathName('');
    }

    public function testScenarioNameRequiresAString(): void
    {
        self::assertSame('scenario', (new ScenarioName('scenario'))->asString());

        $this->expectException(\InvalidArgumentException::class);
        new ScenarioName(123);
    }
}
