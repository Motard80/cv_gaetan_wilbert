<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Csrf.php
 *  Rôle     : Génération et vérification du jeton anti-CSRF.
 *  Couche   : Utils
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Protection CSRF : un jeton aléatoire est stocké en session et intégré au
 *  formulaire. Toute soumission doit présenter un jeton identique.
 */

declare(strict_types=1);

namespace App\Utils;

/**
 * Gestion du jeton CSRF de session.
 */
final class Csrf
{
    /**
     * Clé de session stockant le jeton.
     *
     * @var string
     */
    private const SESSION_KEY = '_csrf_token';

    /**
     * Bornes minimales et maximales de la session (en secondes).
     *
     * @var int
     */
    private const SESSION_LIFETIME = 3600;

    /**
     * Retourne le jeton CSRF courant, en le créant au besoin.
     *
     * @return string Jeton en hexadécimal.
     */
    public static function token(): string
    {
        self::startSession();

        if (empty($_SESSION[self::SESSION_KEY])) {
            // 32 octets cryptographiquement sûrs => 64 caractères hexadécimaux.
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION[self::SESSION_KEY];
    }

    /**
     * Vérifie qu'un jeton soumis correspond au jeton de session.
     *
     * @param string|null $token Jeton reçu du formulaire.
     *
     * @return bool
     */
    public static function check(?string $token): bool
    {
        self::startSession();

        if (!is_string($token) || $token === '') {
            return false;
        }

        $expected = $_SESSION[self::SESSION_KEY] ?? null;

        if (!is_string($expected) || $expected === '') {
            return false;
        }

        // Comparaison à temps constant pour éviter les attaques temporelles.
        return hash_equals($expected, $token);
    }

    /**
     * Démarre la session si elle ne l'est pas déjà.
     *
     * @return void
     */
    private static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'httponly' => true,
                'samesite' => 'Lax',
                'lifetime' => self::SESSION_LIFETIME,
            ]);
            session_start();
        }
    }
}
