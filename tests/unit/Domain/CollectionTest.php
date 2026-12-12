<?php

namespace Mcustiel\Phiremock\Tests\Unit\Domain;

use Mcustiel\Phiremock\Domain\AbstractArrayIterator;
use Mcustiel\Phiremock\Domain\Condition\Conditions\HeaderCondition;
use Mcustiel\Phiremock\Domain\Condition\Conditions\HeaderConditionCollection;
use Mcustiel\Phiremock\Domain\Condition\Conditions\JsonPathCondition;
use Mcustiel\Phiremock\Domain\Condition\Conditions\JsonPathConditionCollection;
use Mcustiel\Phiremock\Domain\Condition\Matchers\MatcherFactory;
use Mcustiel\Phiremock\Domain\Http\HeaderName;
use Mcustiel\Phiremock\Domain\Http\JsonPathName;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AbstractArrayIterator::class)]
#[CoversClass(HeaderConditionCollection::class)]
#[CoversClass(JsonPathConditionCollection::class)]
class CollectionTest extends TestCase
{
    public function testArrayIterator(): void
    {
        $iterator = new AbstractArrayIterator(['a' => 1, 'b' => 2]);

        self::assertCount(2, $iterator);
        self::assertFalse($iterator->isEmpty());

        $values = [];
        foreach ($iterator as $value) {
            $values[] = $value;
        }

        self::assertSame([1, 2], $values);
        self::assertTrue((new AbstractArrayIterator())->isEmpty());
        self::assertCount(0, new AbstractArrayIterator());
    }

    public function testHeaderConditionCollectionWrapsKeys(): void
    {
        $collection = new HeaderConditionCollection();
        $collection->setHeaderCondition(
            new HeaderName('Content-Type'),
            new HeaderCondition(MatcherFactory::sameString('text/plain'))
        );

        self::assertCount(1, $collection);
        self::assertFalse($collection->isEmpty());
        self::assertSame('Content-Type', $collection->key()->asString());
        self::assertCount(1, $collection->iterator());
    }

    public function testJsonPathConditionCollectionWrapsKeys(): void
    {
        $collection = new JsonPathConditionCollection();
        $collection->setPathCondition(
            new JsonPathName('$.name'),
            new JsonPathCondition(MatcherFactory::sameString('value'))
        );

        self::assertCount(1, $collection);
        self::assertFalse($collection->isEmpty());
        self::assertSame('$.name', $collection->key()->asString());
        self::assertCount(1, $collection->iterator());
    }
}
