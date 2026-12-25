<?php

namespace Michel\UniTester;

final class TestFinder
{
    private string $directory;
    public function __construct(string $directory)
    {
        if (!is_dir($directory)) {
            throw new \InvalidArgumentException("Directory '{$directory}' does not exist.");
        }

        $this->directory = $directory;
    }

    public function find(): array
    {
        return $this->findTestClasses();
    }

    private function findTestClasses(): array
    {
        $testClasses = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->directory));
        foreach ($iterator as $file) {
            if ($file->isDir() || $file->getExtension() !== 'php') {
                continue;
            }

            foreach (self::extractClasses($file->getPathname()) as $class) {
                if (class_exists($class) && is_subclass_of($class, TestCase::class) && !(new \ReflectionClass($class))->isAbstract()) {
                    $testClasses[] = $class;
                }
            }
        }
        return $testClasses;
    }

    /**
     * Every class declared in the file, with its namespace.
     *
     * @return string[]
     */
    private static function extractClasses(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new \InvalidArgumentException('File not found: ' . $filePath);
        }

        $tokens = token_get_all(file_get_contents($filePath));
        $nameTokens = [T_STRING, T_NS_SEPARATOR];
        if (defined('T_NAME_QUALIFIED')) {
            // PHP 8 reads "Foo\Bar" as one token
            $nameTokens[] = T_NAME_QUALIFIED;
        }

        $namespace = '';
        $classes = [];
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];
            if (!is_array($token)) {
                continue;
            }

            if ($token[0] === T_NAMESPACE) {
                $namespace = '';
                for ($i++; $i < $count && $tokens[$i] !== ';' && $tokens[$i] !== '{'; $i++) {
                    if (is_array($tokens[$i]) && in_array($tokens[$i][0], $nameTokens, true)) {
                        $namespace .= $tokens[$i][1];
                    }
                }
                continue;
            }

            if ($token[0] !== T_CLASS) {
                continue;
            }
            // "Foo::class" and "new class" are not class declarations
            $previous = self::significantToken($tokens, $i, -1);
            if (is_array($previous) && in_array($previous[0], [T_DOUBLE_COLON, T_NEW], true)) {
                continue;
            }
            $name = self::significantToken($tokens, $i, 1);
            if (is_array($name) && $name[0] === T_STRING) {
                $classes[] = $namespace !== '' ? $namespace . '\\' . $name[1] : $name[1];
            }
        }
        return $classes;
    }

    /**
     * The closest token before ($step = -1) or after ($step = 1), skipping whitespace and comments.
     *
     * @return array|string|null
     */
    private static function significantToken(array $tokens, int $index, int $step)
    {
        for ($i = $index + $step; isset($tokens[$i]); $i += $step) {
            if (is_array($tokens[$i]) && in_array($tokens[$i][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            return $tokens[$i];
        }
        return null;
    }

}
