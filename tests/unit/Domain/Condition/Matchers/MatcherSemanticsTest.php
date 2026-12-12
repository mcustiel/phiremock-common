<?php

namespace Mcustiel\Phiremock\Tests\Unit\Domain\Condition\Matchers;

use Mcustiel\Phiremock\Domain\Condition\ConditionValue;
use Mcustiel\Phiremock\Domain\Condition\Matchers\CaseInsensitiveEquals;
use Mcustiel\Phiremock\Domain\Condition\Matchers\Contains;
use Mcustiel\Phiremock\Domain\Condition\Matchers\Equals;
use Mcustiel\Phiremock\Domain\Condition\Matchers\JsonContains;
use Mcustiel\Phiremock\Domain\Condition\Matchers\JsonEquals;
use Mcustiel\Phiremock\Domain\Condition\Matchers\MatcherFactory;
use Mcustiel\Phiremock\Domain\Condition\Matchers\RegExp;
use Mcustiel\Phiremock\Domain\Condition\MatchersEnum;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Equals::class)]
#[CoversClass(CaseInsensitiveEquals::class)]
#[CoversClass(JsonEquals::class)]
#[CoversClass(MatcherFactory::class)]
class MatcherSemanticsTest extends TestCase
{
    public function testEqualsIsTypeAndValueStrict(): void
    {
        $matcher = new Equals(new ConditionValue('value'));

        self::assertTrue($matcher->matches('value'));
        self::assertFalse($matcher->matches('other'));
        self::assertFalse($matcher->matches(1));

        // Strict comparison: 1 and '1' are distinct, although loose == would match them.
        $numericMatcher = new Equals(new ConditionValue(1));
        self::assertTrue($numericMatcher->matches(1));
        self::assertFalse($numericMatcher->matches('1'));
    }

    public function testSameStringIsCaseInsensitive(): void
    {
        $matcher = MatcherFactory::sameString('Get');

        self::assertTrue($matcher->matches('get'));
        self::assertTrue($matcher->matches('GET'));
        self::assertFalse($matcher->matches('post'));
    }

    public function testJsonEqualsComparesNestedStructures(): void
    {
        $matcher = MatcherFactory::jsonEquals('{"a":1,"b":{"c":2}}');

        self::assertTrue($matcher->matches('{"a":1,"b":{"c":2}}'));
        self::assertTrue($matcher->matches(['a' => 1, 'b' => ['c' => 2]]));
        self::assertFalse($matcher->matches('{"a":1,"b":{"c":3}}'));
        self::assertFalse($matcher->matches('{"a":1}'));
        self::assertFalse($matcher->matches('{"a":"1","b":{"c":2}}'));
        self::assertFalse($matcher->matches('{"a":1,"b":{"c":2,"d":3}}'));
    }

    public function testFactoryCreatesTheExpectedMatchers(): void
    {
        $factory = new MatcherFactory();

        self::assertInstanceOf(Contains::class, $factory->createFrom(MatchersEnum::CONTAINS, 'x'));
        self::assertInstanceOf(Equals::class, $factory->createFrom(MatchersEnum::EQUAL_TO, 'x'));
        self::assertInstanceOf(RegExp::class, $factory->createFrom(MatchersEnum::MATCHES, '/x/'));
        self::assertInstanceOf(JsonEquals::class, $factory->createFrom(MatchersEnum::SAME_JSON, '{"a":1}'));
        self::assertInstanceOf(CaseInsensitiveEquals::class, $factory->createFrom(MatchersEnum::SAME_STRING, 'x'));
        self::assertInstanceOf(JsonContains::class, $factory->createFrom('jsonContains', '{"a":1}'));
    }

    public function testFactoryRejectsAnUnknownMatcher(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new MatcherFactory())->createFrom('unknownMatcher', 'x');
    }
}
