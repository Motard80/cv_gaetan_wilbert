<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Autoloader.php
 *  Rôle     : Autoloader PSR-4 maison (aucune dépendance externe, pas de Composer).
 *  Couche   : Core
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Pourquoi un autoloader maison : le projet n'utilise aucune dépendance
 *  externe ; il fournit donc sa propre implémentation PSR-4 afin de rester
 *  totalement autonome et portable.
 */

declare(strict_types=1);

namespace App\Core;

/**
 * Chargeur automatique de classes conforme au principe PSR-4.
 *
 * Un préfixe de namespace est associé à un dossier de base : la partie du nom
 * de classe située après le préfixe est transformée en chemin de fichier.
 */
final class Autoloader
{
    /**
     * Table de correspondance « préfixe de namespace => dossier de base ».
     *
     * @var array<string, string>
     */
    private array $prefixes = [];

    /**
     * Associe un préfixe de namespace à un dossier de base.
     *
     * @param string $prefix  Préfixe de namespace (ex. « App\ »).
     * @param string $baseDir Dossier absolu correspondant au préfixe.
     *
     * @return void
     */
    public function addNamespace(string $prefix, string $baseDir): void
    {
        $prefix  = trim($prefix, '\\') . '\\';
        $baseDir = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR;

        $this->prefixes[$prefix] = $baseDir;
    }

    /**
     * Crée une instance pré-configurée pour le namespace racine de l'application.
     *
     * @return self
     */
    public static function create(): self
    {
        $autoloader = new self();
        // Le namespace « App\ » est mappé sur le dossier « src/ ».
        $autoloader->addNamespace('App', dirname(__DIR__));

        return $autoloader;
    }

    /**
     * Enregistre l'autoloader auprès de la pile SPL.
     *
     * @return void
     */
    public function register(): void
    {
        spl_autoload_register([$this, 'load']);
    }

    /**
     * Résout et inclut le fichier correspondant à une classe demandée.
     *
     * @param string $class Nom complet (FQCN) de la classe à charger.
     *
     * @return void
     */
    public function load(string $class): void
    {
        foreach ($this->prefixes as $prefix => $baseDir) {
            if (!str_starts_with($class, $prefix)) {
                continue;
            }

            $relative = substr($class, strlen($prefix));
            $file     = $baseDir . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';

            if (is_file($file)) {
                require $file;

                return;
            }
        }
    }
}
