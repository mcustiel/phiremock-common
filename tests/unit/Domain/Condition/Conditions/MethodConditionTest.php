<?php

namespace Mcustiel\Phiremock\Tests\Unit\Domain\Condition\Conditions;

use Mcustiel\Phiremock\Domain\Condition\Conditions\MethodCondition;
use Mcustiel\Phiremock\Domain\Condition\Matchers\MatcherFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(MethodCondition::class)]
class MethodConditionTest extends TestCase
{
    public function testStringRepresentationShowsTheMethod(): void
    {
        $condition = new MethodCondition(MatcherFactory::sameString('GET'));

        self::assertSame('isSameString => GET', (string) $condition);
        self::assertStringNotContainsString('BINARY CONTENTS', (string) $condition);
    }

    public function testRejectsAnUnsupportedMatcher(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new MethodCondition(MatcherFactory::contains('GET'));
    }
}
