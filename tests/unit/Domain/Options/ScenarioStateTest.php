<?php

namespace Mcustiel\Phiremock\Tests\Unit\Domain\Options;

use Mcustiel\Phiremock\Domain\Options\ScenarioState;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ScenarioState::class)]
class ScenarioStateTest extends TestCase
{
    public function testAcceptsTheZeroStringAsAState(): void
    {
        self::assertSame('0', (new ScenarioState('0'))->asString());
    }

    public function testRejectsAnEmptyState(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Scenario state can not be empty');

        new ScenarioState('');
    }

    public function testCreatesTheInitialScenario(): void
    {
        self::assertSame(ScenarioState::INITIAL_SCENARIO, ScenarioState::createInitial()->asString());
    }

    public function testEquals(): void
    {
        self::assertTrue((new ScenarioState('a'))->equals(new ScenarioState('a')));
        self::assertFalse((new ScenarioState('a'))->equals(new ScenarioState('b')));
    }
}
