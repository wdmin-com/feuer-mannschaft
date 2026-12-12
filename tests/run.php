<?php
/**
 * Dependency-free test runner: php tests/run.php
 * Every tests/test-*.php file returns an array of name => callable.
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 */
require __DIR__ . '/bootstrap.php';

$failures = 0;
$count    = 0;

function fm_assert_same($expected, $actual, $message = '') {
    if ($expected !== $actual) {
        throw new RuntimeException(($message ? $message . ': ' : '') . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

function fm_assert_true($condition, $message = '') {
    if (! $condition) {
        throw new RuntimeException($message ?: 'condition is false');
    }
}

foreach (glob(__DIR__ . '/test-*.php') as $file) {
    $tests = require $file;
    foreach ($tests as $name => $test) {
        $count++;
        try {
            $test();
            echo "  ok    {$name}\n";
        } catch (Throwable $error) {
            $failures++;
            echo "  FAIL  {$name}\n        " . $error->getMessage() . ' (' . basename($error->getFile()) . ':' . $error->getLine() . ")\n";
        }
    }
}

echo "\n{$count} Tests, {$failures} Fehler\n";
exit($failures ? 1 : 0);
