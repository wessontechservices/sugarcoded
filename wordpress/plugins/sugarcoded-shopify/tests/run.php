<?php
// Dependency-free test runner. Usage: php tests/run.php
error_reporting(E_ALL);
set_error_handler(function ($no, $str, $file, $line) { throw new ErrorException($str, 0, $no, $file, $line); });

$GLOBALS['scs_t'] = ['pass' => 0, 'fail' => 0];
function t(string $name, callable $fn): void {
    try { $fn(); $GLOBALS['scs_t']['pass']++; echo "ok   $name\n"; }
    catch (Throwable $e) { $GLOBALS['scs_t']['fail']++; echo "FAIL $name\n     " . $e->getMessage() . "\n"; }
}
function same($expected, $actual, string $msg = ''): void {
    if ($expected !== $actual) throw new Exception(($msg ? "$msg: " : '') . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
}
function ok($cond, string $msg = 'assertion failed'): void { if (!$cond) throw new Exception($msg); }
function has(string $needle, string $hay): void { if (strpos($hay, $needle) === false) throw new Exception("missing: $needle"); }
function lacks(string $needle, string $hay): void { if (strpos($hay, $needle) !== false) throw new Exception("unexpected: $needle"); }
function fixture(string $name): array { return json_decode(file_get_contents(__DIR__ . "/fixtures/$name.json"), true); }

require __DIR__ . '/stubs.php';
foreach (['normalise', 'client', 'data', 'render'] as $inc) {
    $f = dirname(__DIR__) . "/includes/$inc.php";
    if (is_file($f)) require $f;
}
foreach (glob(__DIR__ . '/test-*.php') as $file) require $file;

echo "\n{$GLOBALS['scs_t']['pass']} passed, {$GLOBALS['scs_t']['fail']} failed\n";
exit($GLOBALS['scs_t']['fail'] ? 1 : 0);
