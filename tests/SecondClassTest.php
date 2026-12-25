<?php

namespace Test\Michel\UniTester;

use Michel\UniTester\TestCase;

/**
 * A helper declared before the test, in the same file: the finder must still find the test.
 */
final class SecondClassHelper
{
    const TYPE = \stdClass::class;
}

class SecondClassTest extends TestCase
{
    protected function setUp(): void
    {
    }

    protected function tearDown(): void
    {
    }

    protected function execute(): void
    {
        $this->assertStrictEquals('stdClass', SecondClassHelper::TYPE);
    }
}
