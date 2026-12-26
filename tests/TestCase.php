<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : TestCase.php
 *  Rôle     : Micro-framework d'assertions (sans aucune dépendance externe).
 *  Couche   : Tests
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Chaque méthode commençant par « test » est considérée comme un cas de test.
 *  Une instance neuve est créée pour chaque cas (isolation des états).
 */

declare(strict_types=1);

namespace App\Tests;

/**
 * Classe de base des cas de test.
 */
abstract class TestCase
{
    /**
     * Nombre d'assertions exécutées.
     *
     * @var int
     */
    private int $assertionCount = 0;

    /**
     * Messages d'échec enregistrés.
     *
     * @var array<int, string>
     */
    private array $failures = [];

    /**
     * Prépare le cas de test (surchargez si nécessaire).
     *
     * @return void
     */
    public function setUp(): void
    {
    }

    /**
     * Nettoie le cas de test (surchargez si nécessaire).
     *
     * @return void
     */
    public function tearDown(): void
    {
    }

    /**
     * Retourne le nombre d'assertions exécutées.
     *
     * @return int
     */
    public function getAssertionCount(): int
    {
        return $this->assertionCount;
    }

    /**
     * Retourne les messages d'échec.
     *
     * @return array<int, string>
     */
    public function getFailures(): array
    {
        return $this->failures;
    }

    /**
     * Enregistre un échec.
     *
     * @param string $message Description de l'échec.
     *
     * @return void
     */
    public function fail(string $message): void
    {
        $this->failures[] = $message;
    }

    /**
     * Vérifie qu'une condition est vraie.
     *
     * @param bool   $condition Condition à tester.
     * @param string $message   Message affiché en cas d'échec.
     *
     * @return void
     */
    protected function assertTrue(bool $condition, string $message = 'La condition devait être vraie.'): void
    {
        $this->assertionCount++;

        if (!$condition) {
            $this->fail($message);
        }
    }

    /**
     * Vérifie qu'une condition est fausse.
     *
     * @param bool   $condition Condition à tester.
     * @param string $message   Message affiché en cas d'échec.
     *
     * @return void
     */
    protected function assertFalse(bool $condition, string $message = 'La condition devait être fausse.'): void
    {
        $this->assertionCount++;

        if ($condition) {
            $this->fail($message);
        }
    }

    /**
     * Vérifie que deux valeurs sont strictement identiques.
     *
     * @param mixed  $expected Valeur attendue.
     * @param mixed  $actual   Valeur obtenue.
     * @param string $message  Message affiché en cas d'échec.
     *
     * @return void
     */
    protected function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->assertionCount++;

        if ($expected !== $actual) {
            $this->fail(sprintf(
                '%s Attendu : %s, obtenu : %s.',
                $message,
                var_export($expected, true),
                var_export($actual, true)
            ));
        }
    }

    /**
     * Vérifie qu'une valeur est nulle.
     *
     * @param mixed  $actual  Valeur à tester.
     * @param string $message Message affiché en cas d'échec.
     *
     * @return void
     */
    protected function assertNull(mixed $actual, string $message = 'La valeur devait être nulle.'): void
    {
        $this->assertSame(null, $actual, $message);
    }

    /**
     * Vérifie qu'une valeur n'est pas nulle.
     *
     * @param mixed  $actual  Valeur à tester.
     * @param string $message Message affiché en cas d'échec.
     *
     * @return void
     */
    protected function assertNotNull(mixed $actual, string $message = 'La valeur ne devait pas être nulle.'): void
    {
        $this->assertionCount++;

        if ($actual === null) {
            $this->fail($message);
        }
    }

    /**
     * Vérifie le nombre d'éléments d'un tableau.
     *
     * @param int                $expected Nombre attendu.
     * @param array<int, mixed>  $actual   Tableau à compter.
     * @param string             $message  Message affiché en cas d'échec.
     *
     * @return void
     */
    protected function assertCount(int $expected, array $actual, string $message = ''): void
    {
        $this->assertSame($expected, count($actual), $message);
    }

    /**
     * Vérifie qu'une chaîne contient un fragment.
     *
     * @param string $needle   Fragment recherché.
     * @param string $haystack Chaîne testée.
     * @param string $message  Message affiché en cas d'échec.
     *
     * @return void
     */
    protected function assertStringContains(string $needle, string $haystack, string $message = ''): void
    {
        $this->assertionCount++;

        if (!str_contains($haystack, $needle)) {
            $this->fail(sprintf('%s « %s » est absent de « %s ».', $message, $needle, $haystack));
        }
    }

    /**
     * Vérifie qu'une valeur est une instance d'une classe donnée.
     *
     * @param string $class   Nom de classe attendu.
     * @param mixed  $actual  Valeur à tester.
     * @param string $message Message affiché en cas d'échec.
     *
     * @return void
     */
    protected function assertInstanceOf(string $class, mixed $actual, string $message = ''): void
    {
        $this->assertionCount++;

        if (!$actual instanceof $class) {
            $this->fail(sprintf(
                '%s Instance attendue : %s, obtenue : %s.',
                $message,
                $class,
                is_object($actual) ? $actual::class : gettype($actual)
            ));
        }
    }

    /**
     * Vérifie qu'une valeur est supérieure à une autre.
     *
     * @param int    $expected Seuil.
     * @param int    $actual   Valeur testée.
     * @param string $message  Message affiché en cas d'échec.
     *
     * @return void
     */
    protected function assertGreaterThan(int $expected, int $actual, string $message = ''): void
    {
        $this->assertionCount++;

        if ($actual <= $expected) {
            $this->fail(sprintf('%s %d devait être supérieur à %d.', $message, $actual, $expected));
        }
    }
}
