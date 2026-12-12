<?php

namespace Mcustiel\Phiremock\Tests\Unit\Common\Utils;

use Mcustiel\Phiremock\Factory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
class ConverterValidationTest extends TestCase
{
    public function testV1RejectsUnknownOptions(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Unknown expectation options');

        $this->convert(['unknown' => true]);
    }

    public function testV1RequiresARequest(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Expectation request is not set');

        $this->convert(['response' => ['statusCode' => 200]]);
    }

    public function testV1RejectsANonArrayResponse(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid response definition');

        $this->convert(['request' => ['method' => 'GET'], 'response' => 'invalid']);
    }

    public function testRejectsAnUnsupportedVersion(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Unimplemented configuration version: 3');

        (new Factory())->createArrayToExpectationConverterLocator()->locate(['version' => '3']);
    }

    public function testV2RejectsUnknownOptions(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Unknown expectation options');

        $this->convert(['version' => '2', 'unknown' => true]);
    }

    private function convert(array $config): void
    {
        (new Factory())->createArrayToExpectationConverterLocator()
            ->locate($config)
            ->convert($config)
        ;
    }
}
