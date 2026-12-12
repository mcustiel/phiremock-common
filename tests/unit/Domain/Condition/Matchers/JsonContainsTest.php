<?php

namespace Mcustiel\Phiremock\Tests\Unit\Domain\Condition\Matchers;

use Mcustiel\Phiremock\Domain\Condition\Json;
use Mcustiel\Phiremock\Domain\Condition\Matchers\JsonContains;
use Mcustiel\Phiremock\Domain\Condition\Matchers\MatcherFactory;
use Mcustiel\Phiremock\Domain\Condition\MatchersEnum;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(JsonContains::class)]
#[CoversClass(MatcherFactory::class)]
class JsonContainsTest extends TestCase
{
    public function testJsonContainsTokenIsRegisteredAndNamed(): void
    {
        self::assertSame('jsonContains', MatchersEnum::JSON_CONTAINS);
        self::assertTrue(MatchersEnum::isValidMatcher('jsonContains'));

        $matcher = new JsonContains(new Json('{"name":"potato"}'));
        self::assertSame('jsonContains', $matcher->getName());
    }

    #[DataProvider('invalidConfiguredJsonProvider')]
    public function testFactoryRejectsInvalidConfiguredJson(string $json): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new MatcherFactory())->createFrom(MatchersEnum::JSON_CONTAINS, $json);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidConfiguredJsonProvider(): array
    {
        return [
            'malformed' => ['{"name":'],
            'scalar' => ['true'],
        ];
    }

    public function testMatchesWhenRequestContainsTheConfiguredJsonPlusExtraKeys(): void
    {
        $matcher = new JsonContains(new Json('{"name":"potato"}'));

        self::assertTrue($matcher->matches('{"name":"potato","enabled":true}'));
        self::assertTrue($matcher->matches(['name' => 'potato', 'enabled' => true]));
    }

    public function testDoesNotMatchWhenTheRequestIsMissingAConfiguredKey(): void
    {
        $matcher = new JsonContains(new Json('{"name":"potato","enabled":true}'));

        self::assertFalse($matcher->matches('{"name":"potato"}'));
        self::assertFalse($matcher->matches(['name' => 'potato']));
    }

    public function testMatchesNestedContainedJson(): void
    {
        $matcher = new JsonContains(new Json('{"user":{"roles":{"admin":true}}}'));

        self::assertTrue($matcher->matches('{"user":{"name":"potato","roles":{"admin":true,"editor":true}}}'));
    }

    public function testDoesNotMatchWhenANestedConfiguredKeyIsAbsent(): void
    {
        $matcher = new JsonContains(new Json('{"user":{"roles":{"admin":true}}}'));

        self::assertFalse($matcher->matches('{"user":{"name":"potato","roles":{"editor":true}}}'));
    }

    public function testMatchesContainedNestedArrays(): void
    {
        $matcher = new JsonContains(new Json('{"roles":["admin","editor"]}'));

        self::assertTrue($matcher->matches('{"roles":["admin","editor","viewer"]}'));
        self::assertFalse($matcher->matches('{"roles":["admin","viewer"]}'));
    }

    public function testMatchesMatchingJsonContainerTypes(): void
    {
        self::assertTrue((new JsonContains(new Json('{"items":[]}')))->matches('{"items":["a"]}'));
        self::assertTrue((new JsonContains(new Json('{"items":{}}')))->matches('{"items":{"a":1}}'));

        self::assertTrue((new JsonContains(new Json('{"items":[]}')))->matches(['items' => []]));
        self::assertTrue((new JsonContains(new Json('{"items":{}}')))->matches(['items' => ['a' => 1]]));
    }

    #[DataProvider('containerTypeMismatchProvider')]
    public function testDoesNotMatchWhenJsonContainerTypesDiffer(string $configuredJson, string $requestJson): void
    {
        $matcher = new JsonContains(new Json($configuredJson));

        self::assertFalse($matcher->matches($requestJson));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function containerTypeMismatchProvider(): array
    {
        return [
            'configured array vs request object' => ['{"items":[]}', '{"items":{}}'],
            'configured object vs request array' => ['{"items":{}}', '{"items":[]}'],
            'configured object with numeric key vs request array' => ['{"items":{"0":"admin"}}', '{"items":["admin"]}'],
            'empty configured object vs request array' => ['{}', '[1,2]'],
            'empty configured array vs request object' => ['[]', '{}'],
        ];
    }

    #[DataProvider('typeMismatchedRequestProvider')]
    public function testDoesNotMatchWhenALeafValueHasADifferentTypeOrValue(string $configuredJson, $requestValue): void
    {
        $matcher = new JsonContains(new Json($configuredJson));

        self::assertFalse($matcher->matches($requestValue));
    }

    /**
     * @return array<string, array{string, mixed}>
     */
    public static function typeMismatchedRequestProvider(): array
    {
        return [
            'string request with stringified number' => ['{"count":1}', '{"count":"1"}'],
            'array request with stringified number' => ['{"count":1}', ['count' => '1']],
            'number replaced by boolean' => ['{"count":1}', '{"count":true}'],
            'boolean replaced by number' => ['{"flag":true}', '{"flag":1}'],
        ];
    }

    public function testMatchesWhenTheConfiguredLeafIsNull(): void
    {
        $matcher = new JsonContains(new Json('{"a":null}'));

        self::assertTrue($matcher->matches('{"a":null}'));
    }

    #[DataProvider('nonObjectRequestProvider')]
    public function testDoesNotMatchStringsThatAreNotJsonObjects($value): void
    {
        $matcher = new JsonContains(new Json('{"name":"potato"}'));

        self::assertFalse($matcher->matches($value));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function nonObjectRequestProvider(): array
    {
        return [
            'scalar json' => ['true'],
            'number json' => ['123'],
            'string json' => ['"potato"'],
            'null json' => ['null'],
            'malformed json' => ['{"name":'],
            'plain string' => ['potato'],
        ];
    }

    public function testDoesNotMatchValuesThatAreNotArrays(): void
    {
        $matcher = new JsonContains(new Json('{"name":"potato"}'));

        self::assertFalse($matcher->matches(1));
        self::assertFalse($matcher->matches(true));
        self::assertFalse($matcher->matches(null));
        self::assertFalse($matcher->matches(new \stdClass()));
    }
}
