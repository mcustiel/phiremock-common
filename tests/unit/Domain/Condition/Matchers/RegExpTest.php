<?php

namespace Mcustiel\Phiremock\Tests\Unit\Domain\Condition\Matchers;

use Mcustiel\Phiremock\Domain\Condition\Matchers\RegExp;
use Mcustiel\Phiremock\Domain\Condition\Pattern;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RegExp::class)]
class RegExpTest extends TestCase
{
    public function testMatchesAndDoesNotMatch(): void
    {
        $matcher = new RegExp(new Pattern('/^get$/i'));

        self::assertTrue($matcher->matches('GET'));
        self::assertTrue($matcher->matches('get'));
        self::assertFalse($matcher->matches('post'));
    }

    public function testRegexExecutionErrorDoesNotMatch(): void
    {
        $matcher = new RegExp(new Pattern('/./u'));

        self::assertFalse($matcher->matches("\xFF"));
    }

    public function testNonStringSubjectDoesNotMatch(): void
    {
        $matcher = new RegExp(new Pattern('/.*/'));

        self::assertFalse($matcher->matches(['not', 'a', 'string']));
    }

    public function testPregMatchErrorIsNotTreatedAsAMatch(): void
    {
        $matcher = new RegExp(new Pattern('/^.*$/u'));

        // \xFF is not valid UTF-8, so preg_match() returns false (a PCRE error).
        self::assertFalse($matcher->matches("\xFF"));
    }
}
