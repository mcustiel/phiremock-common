<?php

namespace Mcustiel\Phiremock\Tests\Unit\Domain\Http;

use Mcustiel\Phiremock\Domain\Http\Method;
use Mcustiel\Phiremock\Domain\Http\MethodsEnum;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Method::class)]
class MethodTest extends TestCase
{
    public function testConstructionEmitsNoOutput(): void
    {
        ob_start();
        new Method(MethodsEnum::GET);
        $output = ob_get_clean();

        self::assertSame('', $output);
    }

    public function testStoresTheMethodInLowerCase(): void
    {
        self::assertSame('get', (new Method('GET'))->asString());
        self::assertSame('post', (new Method('Post'))->asString());
    }

    #[DataProvider('factoryMethodProvider')]
    public function testFactoryMethods(string $factoryMethod, string $expected): void
    {
        self::assertSame($expected, Method::{$factoryMethod}()->asString());
    }

    /**
     * @return array<array{string, string}>
     */
    public static function factoryMethodProvider(): array
    {
        return [
            'get' => ['get', 'get'],
            'post' => ['post', 'post'],
            'put' => ['put', 'put'],
            'delete' => ['delete', 'delete'],
            'fetch' => ['fetch', 'fetch'],
            'options' => ['options', 'options'],
            'patch' => ['patch', 'patch'],
            'head' => ['head', 'head'],
            'link' => ['link', 'link'],
            'query' => ['query', 'query'],
        ];
    }

    public function testRejectsAnInvalidMethod(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Method('INVALID');
    }

    public function testEquals(): void
    {
        self::assertTrue((new Method('GET'))->equals(new Method('get')));
        self::assertFalse((new Method('GET'))->equals(new Method('POST')));
    }
}
