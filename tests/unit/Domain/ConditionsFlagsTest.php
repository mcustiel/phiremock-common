<?php

namespace Mcustiel\Phiremock\Tests\Unit\Domain;

use Mcustiel\Phiremock\Domain\Condition\Conditions\FormFieldCondition;
use Mcustiel\Phiremock\Domain\Condition\Conditions\FormFieldConditionIterator;
use Mcustiel\Phiremock\Domain\Condition\Conditions\HeaderCondition;
use Mcustiel\Phiremock\Domain\Condition\Conditions\HeaderConditionIterator;
use Mcustiel\Phiremock\Domain\Condition\Conditions\JsonPathCondition;
use Mcustiel\Phiremock\Domain\Condition\Conditions\JsonPathConditionIterator;
use Mcustiel\Phiremock\Domain\Condition\Conditions\MethodCondition;
use Mcustiel\Phiremock\Domain\Condition\Matchers\MatcherFactory;
use Mcustiel\Phiremock\Domain\Conditions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Conditions::class)]
class ConditionsFlagsTest extends TestCase
{
    public function testEmptyConditionsHaveNoFlags(): void
    {
        $conditions = new Conditions();

        self::assertFalse($conditions->hasMethod());
        self::assertFalse($conditions->hasUrl());
        self::assertFalse($conditions->hasBody());
        self::assertFalse($conditions->hasHeaders());
        self::assertFalse($conditions->hasFormFields());
        self::assertFalse($conditions->hasScenarioState());
        self::assertFalse($conditions->hasJsonPath());
    }

    public function testEmptyIteratorsAreTreatedAsAbsent(): void
    {
        $conditions = new Conditions(
            null,
            null,
            null,
            new HeaderConditionIterator(),
            new FormFieldConditionIterator(),
            null,
            new JsonPathConditionIterator()
        );

        self::assertFalse($conditions->hasHeaders());
        self::assertFalse($conditions->hasFormFields());
        self::assertFalse($conditions->hasJsonPath());
    }

    public function testNonEmptyIteratorsAreTreatedAsPresent(): void
    {
        $matcher = MatcherFactory::sameString('value');
        $conditions = new Conditions(
            new MethodCondition(MatcherFactory::sameString('GET')),
            null,
            null,
            new HeaderConditionIterator(['Content-Type' => new HeaderCondition($matcher)]),
            new FormFieldConditionIterator(['name' => new FormFieldCondition($matcher)]),
            null,
            new JsonPathConditionIterator(['$.name' => new JsonPathCondition($matcher)])
        );

        self::assertTrue($conditions->hasMethod());
        self::assertTrue($conditions->hasHeaders());
        self::assertTrue($conditions->hasFormFields());
        self::assertTrue($conditions->hasJsonPath());
    }
}
