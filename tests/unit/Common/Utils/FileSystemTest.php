<?php

namespace Mcustiel\Phiremock\Tests\Unit\Common\Utils;

use Mcustiel\Phiremock\Common\Utils\FileSystem;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(FileSystem::class)]
class FileSystemTest extends TestCase
{
    public function testExistingPathIsReturnedWithoutTrailingSeparator(): void
    {
        $fileSystem = new FileSystem();

        self::assertSame(
            str_replace(\DIRECTORY_SEPARATOR, '/', __FILE__),
            $fileSystem->getRealPath(__FILE__)
        );
    }

    public function testMissingPathUnderExistingParentKeepsTheTail(): void
    {
        $fileSystem = new FileSystem();
        $missingPath = rtrim(sys_get_temp_dir(), '/').'/phiremock-missing-'.uniqid('', true).'/nested';

        self::assertSame(
            str_replace(\DIRECTORY_SEPARATOR, '/', $missingPath),
            $fileSystem->getRealPath($missingPath)
        );
    }

    public function testMissingAbsolutePathTerminatesAndHasNoTrailingSeparator(): void
    {
        $fileSystem = new FileSystem();
        $missingPath = '/phiremock-missing-'.uniqid('', true).'/nested';

        self::assertSame($missingPath, $fileSystem->getRealPath($missingPath));
    }
}
