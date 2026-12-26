<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : run.php
 *  Rôle     : Lanceur de tests : découvre et exécute tous les cas de test.
 *  Couche   : Tests
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Utilisation :
 *    php tests/run.php
 *
 *  Code de sortie : 0 si tous les tests passent, 1 sinon.
 */

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

// Découverte des fichiers de tests unitaires.
$testFiles = glob(__DIR__ . '/Unit/*Test.php') ?: [];
sort($testFiles);

if ($testFiles === []) {
    fwrite(STDERR, "Aucun fichier de test trouvé.\n");
    exit(1);
}

/** @var array<int, string> $classes */
$classes = [];
foreach ($testFiles as $file) {
    require $file;
    $classes[] = 'App\\Tests\\Unit\\' . basename($file, '.php');
}

$totalTests      = 0;
$passedTests     = 0;
$failedTests     = 0;
$totalAssertions = 0;
/** @var array<int, string> $failureMessages */
$failureMessages = [];

echo "Exécution des tests unitaires\n";
echo str_repeat('-', 60) . "\n";

foreach ($classes as $class) {
    if (!class_exists($class)) {
        continue;
    }

    $reflection = new \ReflectionClass($class);
    $methods    = array_filter(
        $reflection->getMethods(\ReflectionMethod::IS_PUBLIC),
        static fn (\ReflectionMethod $method): bool => str_starts_with($method->getName(), 'test')
    );

    echo "\n" . $reflection->getShortName() . "\n";

    foreach ($methods as $method) {
        $totalTests++;

        /** @var \App\Tests\TestCase $instance */
        $instance = $reflection->newInstance();

        try {
            $instance->setUp();
            $method->invoke($instance);
        } catch (\Throwable $exception) {
            $instance->fail('Exception non attendue : ' . $exception->getMessage());
        } finally {
            try {
                $instance->tearDown();
            } catch (\Throwable $exception) {
                // Un échec de nettoyage ne doit pas masquer le test.
            }
        }

        $totalAssertions += $instance->getAssertionCount();
        $methodFailures   = $instance->getFailures();

        if ($methodFailures === []) {
            $passedTests++;
            echo "  [OK]   " . $method->getName() . "\n";
        } else {
            $failedTests++;
            echo "  [FAIL] " . $method->getName() . "\n";
            foreach ($methodFailures as $failure) {
                $failureMessages[] = sprintf('%s::%s — %s', $class, $method->getName(), $failure);
            }
        }
    }
}

echo "\n" . str_repeat('-', 60) . "\n";

if ($failureMessages !== []) {
    echo "\nDétail des échecs :\n";
    foreach ($failureMessages as $message) {
        echo '  - ' . $message . "\n";
    }
    echo "\n";
}

printf(
    "Total : %d cas de test | %d réussis | %d échoués | %d assertions\n",
    $totalTests,
    $passedTests,
    $failedTests,
    $totalAssertions
);

exit($failedTests === 0 ? 0 : 1);
