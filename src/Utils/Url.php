<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Url.php
 *  Rôle     : Calcul du chemin de base de l'application et préfixage des URL.
 *  Couche   : Utils
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  L'application peut être servie à la racine d'un domaine (DocumentRoot sur
 *  public/) ou dans un sous-dossier (ex. http://localhost/projet/public/).
 *  Le chemin de base est déduit automatiquement de SCRIPT_NAME : aucune
 *  configuration manuelle n'est requise, et un déploiement à la racine comme
 *  en sous-dossier fonctionne sans modification.
 */

declare(strict_types=1);

namespace App\Utils;

/**
 * Helper statique de gestion du chemin de base.
 */
final class Url
{
    /**
     * Chemin de base mis en cache (null tant qu'il n'a pas été calculé).
     *
     * @var string|null
     */
    private static ?string $basePath = null;

    /**
     * Retourne le chemin de base sous lequel l'application est servie.
     *
     * Il est déduit de SCRIPT_NAME, qui correspond toujours au front controller
     * (public/index.php). À la racine, il vaut une chaîne vide ; dans un
     * sous-dossier, il vaut par exemple « /cv_gaetan_wilbert/public ».
     *
     * @return string Chemin de base sans slash final (chaîne vide à la racine).
     */
    public static function basePath(): string
    {
        if (self::$basePath === null) {
            $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php');
            $script = str_replace('\\', '/', $script);

            $directory = rtrim(dirname($script), '/');

            // dirname() retourne « . » ou « / » lorsque le script est à la racine.
            self::$basePath = ($directory === '.' || $directory === '/') ? '' : $directory;
        }

        return self::$basePath;
    }

    /**
     * Préfixe un chemin interne par le chemin de base de l'application.
     *
     * Les URL déjà absolues (http, https) et protocolaires (//) sont retournées
     * telles quelles afin de ne jamais les altérer.
     *
     * @param string $path Chemin interne (ex. « /cv » ou « /assets/css/style.css »).
     *
     * @return string URL complète, prête à être utilisée dans une réponse.
     */
    public static function to(string $path): string
    {
        // URL absolue ou protocolaire : aucun préfixage.
        if (preg_match('#^(?:[a-z][a-z0-9+.\-]*:)?//#i', $path) === 1) {
            return $path;
        }

        if ($path === '' || $path === '/') {
            return self::basePath() === '' ? '/' : self::basePath() . '/';
        }

        if ($path[0] !== '/') {
            $path = '/' . $path;
        }

        return self::basePath() . $path;
    }
}
