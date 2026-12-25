<?php

declare(strict_types=1);

/**
 * Lanceur de tests minimaliste, sans dépendance.
 *
 *   php tests/run.php            => tous les tests
 *   php tests/run.php Unit       => seulement le dossier tests/Unit
 *
 * Chaque fichier *Test.php déclare ses tests avec test('description', function () { ... }).
 * (Une migration vers PHPUnit reste possible : la logique des tests est identique.)
 */

$config = require dirname(__DIR__) . '/bootstrap.php';
require __DIR__ . '/support.php';

$filter = $argv[1] ?? '';
$files = glob(__DIR__ . '/{Unit,Integration,Security}/*Test.php', GLOB_BRACE) ?: [];
sort($files);

$passed = 0;
$failed = [];
$start = microtime(true);

foreach ($files as $file) {
    if ($filter !== '' && !str_contains($file, '/' . $filter . '/')) {
        continue;
    }
    $GLOBALS['__tests'] = [];
    require $file;
    $suite = basename(dirname($file)) . '/' . basename($file, '.php');
    echo "\n\033[1m{$suite}\033[0m\n";

    foreach ($GLOBALS['__tests'] as [$name, $fn]) {
        try {
            $fn();
            $passed++;
            echo "  \033[32m✔\033[0m {$name}\n";
        } catch (\Throwable $e) {
            $failed[] = "{$suite} › {$name}\n      " . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
            echo "  \033[31m✘ {$name}\033[0m\n      " . $e->getMessage() . "\n";
        }
    }
}

$duration = round(microtime(true) - $start, 2);
echo "\n" . str_repeat('─', 60) . "\n";
if ($failed === []) {
    echo "\033[32m{$passed} tests réussis\033[0m en {$duration} s\n";
    exit(0);
}
echo "\033[31m" . count($failed) . " échec(s)\033[0m, {$passed} réussi(s) en {$duration} s\n\n" . implode("\n", $failed) . "\n";
exit(1);
