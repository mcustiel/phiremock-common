<?php

namespace Mcustiel\Phiremock\Tests\Unit\Common\Utils\V2;

use Mcustiel\Phiremock\Common\Utils\V2\ArrayToHttpResponseConverter;
use Mcustiel\Phiremock\Domain\HttpResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ArrayToHttpResponseConverter::class)]
class ArrayToHttpResponseConverterTest extends TestCase
{
    public function testResponseIsOptionalAndDefaultsToEmptyOk(): void
    {
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        try {
            $response = (new ArrayToHttpResponseConverter())->convert(['delayMillis' => 1000]);
        } finally {
            restore_error_handler();
        }

        self::assertInstanceOf(HttpResponse::class, $response);
        self::assertSame(200, $response->getStatusCode()->asInt());
        self::assertSame(1000, $response->getDelayMillis()->asInt());
    }

    public function testExplicitResponseIsConverted(): void
    {
        $response = (new ArrayToHttpResponseConverter())->convert([
            'response' => ['statusCode' => 201, 'body' => 'created'],
        ]);

        self::assertInstanceOf(HttpResponse::class, $response);
        self::assertSame(201, $response->getStatusCode()->asInt());
        self::assertSame('created', $response->getBody()->asString());
    }

    public function testRejectsANonArrayResponse(): void
    {
        $this->expectException(\Exception::class);

        (new ArrayToHttpResponseConverter())->convert(['response' => 'not-an-array']);
    }
}
