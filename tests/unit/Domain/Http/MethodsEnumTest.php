<?php

namespace Mcustiel\Phiremock\Tests\Unit\Domain\Http;

use Mcustiel\Phiremock\Domain\Http\MethodsEnum;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(MethodsEnum::class)]
class MethodsEnumTest extends TestCase
{
    #[DataProvider('validMethodProvider')]
    public function testAcceptsValidMethodsCaseInsensitively(string $method): void
    {
        self::assertTrue(MethodsEnum::isValid($method));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validMethodProvider(): array
    {
        return [
            'upper case' => ['GET'],
            'lower case' => ['get'],
            'mixed case' => ['Post'],
            'link' => ['LINK'],
            'query' => ['QUERY'],
        ];
    }

    public function testRejectsAnUnknownMethod(): void
    {
        self::assertFalse(MethodsEnum::isValid('TRACE'));
    }
}
