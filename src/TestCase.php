<?php

namespace Michel\UniTester;

use Exception;
use LogicException;
use Michel\UniTester\Exception\AssertionFailureException;
use Michel\UniTester\Console\Output;
use Psr\Container\ContainerInterface;
use Throwable;

abstract class TestCase
{
    private int $assertions = 0;
    private ?ContainerInterface $container;
    private ?Output $output = null;

    final public function __construct(?ContainerInterface $container = null)
    {
        $this->container = $container;
    }

    final public function setOutput(Output $output): void
    {
        $this->output = $output;
    }

    final protected function log(string $message): void
    {
        if ($this->output) {
            $this->output->writeln($message);
        }
    }

    final protected function dump($value): void
    {
        if ($this->output) {
            $this->output->writeln(_dump_with_type($value));
        }
    }

    abstract protected function setUp(): void;

    abstract protected function tearDown(): void;

    abstract protected function execute(): void;

    final public function run(): void
    {
        try {
            $this->setUp();
            $this->execute();
        } catch (Throwable $e) {
            // Clean up even when setUp() failed, but report the first error, not one from tearDown()
            try {
                $this->tearDown();
            } catch (Throwable $tearDownError) {
            }
            throw $e;
        }
        $this->tearDown();
    }

    final public function getContainer(): ContainerInterface
    {
        if ($this->container === null) {
            throw new LogicException('Container not set in Michel\UniTester\TestExecutor.');
        }

        return $this->container;
    }

    final protected function assertStrictEquals($expected, $actual, string $message = ''): void
    {
        assert_strict_equals($expected, $actual, $message);
        $this->assertions++;
    }

    final protected function assertEquals($expected, $actual, string $message = ''): void
    {
        assert_equals($expected, $actual, $message);
        $this->assertions++;
    }

    final protected function assertNotStrictEquals($expected, $actual, string $message = ''): void
    {
        assert_not_strict_equals($expected, $actual, $message);
        $this->assertions++;
    }

    final protected function assertNotEquals($expected, $actual, string $message = ''): void
    {
        assert_not_equals($expected, $actual, $message);
        $this->assertions++;
    }

    final protected function assertSimilar($expected, $actual, string $message = ''): void
    {
        assert_similar($expected, $actual, $message);
        $this->assertions++;
    }

    final protected function assertTrue($condition, string $message = ''): void
    {
        assert_true($condition, $message);
        $this->assertions++;
    }

    final protected function assertFalse($condition, string $message = ''): void
    {
        assert_false($condition, $message);
        $this->assertions++;
    }

    final protected function assertNull($value, string $message = ''): void
    {
        assert_null($value, $message);
        $this->assertions++;
    }

    final protected function assertNotNull($value, string $message = ''): void
    {
        assert_not_null($value, $message);
        $this->assertions++;
    }

    final protected function assertEmpty($value, string $message = ''): void
    {
        assert_empty($value, $message);
        $this->assertions++;
    }

    final protected function assertNotEmpty($value, string $message = ''): void
    {
        assert_not_empty($value, $message);
        $this->assertions++;
    }

    final protected function assertInstanceOf(string $expected, $actual, string $message = ''): void
    {
        assert_instanceof($expected, $actual, $message);
        $this->assertions++;
    }


    final protected function assertStringLength($string, int $length, string $message = ''): void
    {
        assert_string_length($string, $length, $message);
        $this->assertions++;
    }

    final protected function assertStringContains(string $haystack, $needle, string $message = ''): void
    {
        assert_string_contains($haystack, $needle, $message);
        $this->assertions++;
    }

    final protected function assertStringStartsWith(string $haystack, $needle, string $message = ''): void
    {
        assert_string_starts_with($haystack, $needle, $message);
        $this->assertions++;
    }

    final protected function assertStringEndsWith(string $haystack, $needle, string $message = ''): void
    {
        assert_string_ends_with($haystack, $needle, $message);
        $this->assertions++;
    }

    final protected function assertPositiveInt($value, string $message = ''): void
    {
        assert_positive_int($value, $message);
        $this->assertions++;
    }

    final protected function assertNegativeInt($value, string $message = ''): void
    {
        assert_negative_int($value, $message);
        $this->assertions++;
    }

    final protected function expectException(string $exception, callable $callable, ?string $message = null): void
    {
        try {
            $callable();
            throw new AssertionFailureException('Expected exception not thrown. : ' . $exception);
        } catch (Throwable $e) {
            if ($e instanceof AssertionFailureException) {
                throw $e;
            }
            assert_equals($exception, get_class($e));
            if ($message !== null) {
                assert_equals($message, $e->getMessage());
            }
            $this->assertions++;
        }
    }

    final protected function assertCount(int $expectedCount, $haystack, string $message = ''): void
    {
        assert_count($expectedCount, $haystack, $message);
        $this->assertions++;
    }

    final protected function assertArrayHasKey($key, $array, string $message = ''): void
    {
        assert_array_has_key($key, $array, $message);
        $this->assertions++;
    }

    final protected function fail(string $message = ''): void
    {
        fail($message);
    }


    final protected function assertExecutionTimeLessThan(float $maxMs, callable $callback, string $message = ''): void
    {
        assert_execution_time_less_than($maxMs, $callback, $message);
        $this->assertions++;
    }

    final protected function assertMemoryUsageLessThan(int $maxBytes, callable $callback, string $message = ''): void
    {
        assert_memory_usage_less_than($maxBytes, $callback, $message);
        $this->assertions++;
    }

    final protected function assertPeakMemoryUsageLessThan(int $maxBytes, callable $callback, string $message = ''): void
    {
        assert_peak_memory_usage_less_than($maxBytes, $callback, $message);
        $this->assertions++;
    }

    final protected function assertFileExists(string $path, string $message = ''): void
    {
        assert_file_exists($path, $message);
        $this->assertions++;
    }

    final protected function assertFileNotExists(string $path, string $message = ''): void
    {
        assert_file_not_exists($path, $message);
        $this->assertions++;
    }

    final protected function assertDirectoryExists(string $path, string $message = ''): void
    {
        assert_directory_exists($path, $message);
        $this->assertions++;
    }

    final protected function assertIsReadable(string $path, string $message = ''): void
    {
        assert_is_readable($path, $message);
        $this->assertions++;
    }

    final protected function assertIsWritable(string $path, string $message = ''): void
    {
        assert_is_writable($path, $message);
        $this->assertions++;
    }

    final public function getAssertions(): int
    {
        return $this->assertions;
    }
}
