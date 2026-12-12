<?php

namespace Mcustiel\Phiremock\Tests\Unit\Common\Utils\V1;

use Mcustiel\Phiremock\Common\Utils\V1\ArrayToScenarioStateInfoConverter;
use Mcustiel\Phiremock\Common\Utils\V1\ArrayToStateConditionsConverter;
use Mcustiel\Phiremock\Common\Utils\V1\ScenarioStateInfoToArrayConverter;
use Mcustiel\Phiremock\Domain\Options\ScenarioName;
use Mcustiel\Phiremock\Domain\Options\ScenarioState;
use Mcustiel\Phiremock\Domain\ScenarioStateInfo;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ArrayToScenarioStateInfoConverter::class)]
#[CoversClass(ArrayToStateConditionsConverter::class)]
#[CoversClass(ScenarioStateInfoToArrayConverter::class)]
class ScenarioStateConvertersTest extends TestCase
{
    public function testScenarioStateInfoRoundTrip(): void
    {
        $info = (new ArrayToScenarioStateInfoConverter())->convert([
            'scenarioName' => 'scenario',
            'scenarioState' => 'state',
        ]);

        self::assertSame('scenario', $info->getScenarioName()->asString());
        self::assertSame('state', $info->getScenarioState()->asString());

        self::assertSame(
            ['scenarioName' => 'scenario', 'scenarioState' => 'state'],
            (new ScenarioStateInfoToArrayConverter())->convert($info)
        );
    }

    public function testScenarioStateInfoRequiresNameAndState(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new ArrayToScenarioStateInfoConverter())->convert(['scenarioName' => 'scenario']);
    }

    public function testStateConditionsAreOptional(): void
    {
        $empty = (new ArrayToStateConditionsConverter())->convert([]);
        self::assertFalse($empty->hasScenarioName());
        self::assertFalse($empty->hasScenarioStateIs());

        $conditions = (new ArrayToStateConditionsConverter())->convert([
            'scenarioName' => 'scenario',
            'scenarioStateIs' => 'state',
        ]);
        self::assertTrue($conditions->hasScenarioName());
        self::assertTrue($conditions->hasScenarioStateIs());
        self::assertSame('scenario', $conditions->getScenarioName()->asString());
        self::assertSame('state', $conditions->getScenarioStateIs()->asString());
    }

    public function testDomainObjectsAreConstructedFromTheExpectedValues(): void
    {
        $info = new ScenarioStateInfo(new ScenarioName('scenario'), new ScenarioState('state'));

        self::assertSame('scenario', $info->getScenarioName()->asString());
    }
}
