<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Flash.php
 *  Rôle     : Messages éphémères stockés en session (patron « flash »).
 *  Couche   : Utils
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Un message flash survit à une redirection puis est consommé une seule fois
 *  lors de son affichage.
 */

declare(strict_types=1);

namespace App\Utils;

/**
 * Gestion des messages flash en session.
 */
final class Flash
{
    /**
     * Clé de session contenant les messages flash.
     *
     * @var string
     */
    private const SESSION_KEY = '_flash';

    /**
     * Enregistre un message flash.
     *
     * @param string $key     Identifiant du message.
     * @param string $message Contenu du message.
     *
     * @return void
     */
    public static function set(string $key, string $message): void
    {
        self::startSession();
        $_SESSION[self::SESSION_KEY][$key] = $message;
    }

    /**
     * Indique si un message flash existe pour la clé donnée.
     *
     * @param string $key Identifiant du message.
     *
     * @return bool
     */
    public static function has(string $key): bool
    {
        self::startSession();

        return isset($_SESSION[self::SESSION_KEY][$key]);
    }

    /**
     * Consomme et retourne un message flash.
     *
     * @param string $key Identifiant du message.
     *
     * @return string|null Contenu du message ou null si absent.
     */
    public static function get(string $key): ?string
    {
        self::startSession();

        if (!isset($_SESSION[self::SESSION_KEY][$key])) {
            return null;
        }

        $message = (string) $_SESSION[self::SESSION_KEY][$key];
        unset($_SESSION[self::SESSION_KEY][$key]);

        return $message;
    }

    /**
     * Démarre la session si nécessaire.
     *
     * @return void
     */
    private static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}
