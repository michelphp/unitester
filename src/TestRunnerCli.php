<?php

namespace Michel\UniTester;

use InvalidArgumentException;
use LogicException;
use Michel\UniTester\Console\ArgParser;
use Michel\UniTester\Console\Output;
use Throwable;

final class TestRunnerCli
{
    const VERSION = '1.0.0';

    const CLI_ERROR = 1;
    const CLI_SUCCESS = 0;

    public static function run(Output $output, ?array $args = null): int
    {
        if (php_sapi_name() !== 'cli') {
            throw new LogicException('This script can only be run from the command line.');
        }

        set_time_limit(0);

        try {
            $args = $args ?? $_SERVER['argv'] ?? [];
            $arg = new ArgParser($args);
            foreach ($arg->getOptions() as $name => $value) {
                if (!in_array($name, self::allowedOptions(), true)) {
                    throw new InvalidArgumentException('Invalid option: ' . $name);
                }
            }

            if ($arg->hasOption('help')) {
                self::printUsage($output);
                return self::CLI_SUCCESS;
            }

            if ($arg->hasOption('version')) {
                $output->writeln(sprintf('PHP UniTester version %s', self::VERSION));
                return self::CLI_SUCCESS;
            }

            if (count($arg->getArguments()) === 0) {
                self::printUsage($output);
                return self::CLI_SUCCESS;
            }

            if (count($arg->getArguments()) > 1) {
                throw new InvalidArgumentException('Too many arguments, only one allowed.');
            }

            $dir = $arg->getArgumentValue(0);
            if (!self::isAbsolutePath($dir)) {
                $dir = getcwd() . DIRECTORY_SEPARATOR . $dir;
            }


            $testFinder = new TestFinder($dir);
            $envFile = getcwd() . DIRECTORY_SEPARATOR. '.env.test';
            self::loadEnv($envFile);
            $testExecutor = new TestExecutor($testFinder->find(), $output);
            return $testExecutor->run() === 0 ? self::CLI_SUCCESS : self::CLI_ERROR;

        } catch (Throwable $e) {
            $output->error($e->getMessage());
            return self::CLI_ERROR;
        }
    }


    private static function printUsage(Output $output): void
    {
        $output->writeln('Usage PHP UniTester : [options] [folder]');
        $output->writeln('Options:');
        $output->writeln('  --help       Show this help message');
        $output->writeln('  --version    Show the version number');

        $output->writeln('Examples:');
        $output->writeln('  Run all tests in tests folder : bin/unitester tests/');
        $output->writeln('  Display help                  : bin/unitester --help');
        $output->writeln('  Show version                  : bin/unitester --version');
    }

    private static function isAbsolutePath(string $path): bool
    {
        // "/tests", "\tests", or a Windows drive: "C:\tests", "C:/tests"
        return strncmp($path, '/', 1) === 0
            || strncmp($path, '\\', 1) === 0
            || preg_match('#^[A-Za-z]:[\\\\/]#', $path) === 1;
    }

    private static function allowedOptions(): array
    {
        return ['help', 'version'];
    }

    private static function loadEnv(string $path): void {
        if (!file_exists($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if (strpos(trim($line), '#') === 0) {
                continue;
            }
            if (strpos($line, '=') === false) {
                continue;
            }
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            if (strpos($name, 'export ') === 0) {
                $name = trim(substr($name, 7));
            }
            if ($name === '') {
                continue;
            }
            $value = self::processEnvValue($value);
            if (!array_key_exists($name, $_ENV)) {
                putenv(sprintf('%s=%s', $name, $value));
                $_ENV[$name] = $value;
            }
        }
    }

    private static function processEnvValue(string $value)
    {
        $value = trim($value);
        if (is_numeric($value)) {
            $int = filter_var($value, FILTER_VALIDATE_INT);
            if ($int !== false) {
                return $int;
            }
            return (float) $value;
        }
        if (empty($value)) {
            return null;
        }


        if (strtolower($value) === 'true') {
            return true;
        }
        if (strtolower($value) === 'false') {
            return false;
        }
        if (in_array($value, ['null', 'NULL'], true)) {
            return null;
        }

        $first = $value[0] ?? null;
        $last = $value[strlen($value) - 1] ?? null;
        if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
            return trim(substr($value, 1, -1));
        }
        return $value;
    }
}
