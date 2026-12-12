<?php

namespace Mcustiel\Phiremock\Tests\Unit\Domain\Condition;

use Mcustiel\Phiremock\Domain\Condition\Json;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Json::class)]
class JsonTest extends TestCase
{
    #[DataProvider('validJsonProvider')]
    public function testAcceptsJsonObjectsAndArrays(string $json, string $expected): void
    {
        self::assertSame($expected, (new Json($json))->asString());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function validJsonProvider(): array
    {
        return [
            'object' => ['{"a":1}', '{"a":1}'],
            'array' => ['[1,2]', '[1,2]'],
            'empty object' => ['{}', '[]'],
            'empty array' => ['[]', '[]'],
        ];
    }

    public function testPreservesContainerTypesWhenExposingTheDecodedValue(): void
    {
        $object = (new Json('{"items":{}}'))->getJsonValue();
        self::assertInstanceOf(\stdClass::class, $object);
        self::assertInstanceOf(\stdClass::class, $object->items);

        $array = (new Json('{"items":[]}'))->getJsonValue();
        self::assertInstanceOf(\stdClass::class, $array);
        self::assertIsArray($array->items);
    }

    #[DataProvider('invalidJsonProvider')]
    public function testRejectsInvalidJson(string $json): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Json($json);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidJsonProvider(): array
    {
        return [
            'malformed' => ['{"a":'],
            'number' => ['123'],
            'boolean' => ['true'],
            'string' => ['"hello"'],
            'null' => ['null'],
        ];
    }
}
