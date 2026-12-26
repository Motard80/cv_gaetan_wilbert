<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Sanitizer.php
 *  Rôle     : Échappement et nettoyage des données.
 *  Couche   : Utils
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Toute sortie affichée dans une vue DOIT passer par Sanitizer::escape() afin
 *  de neutraliser les injections HTML (faille XSS).
 */

declare(strict_types=1);

namespace App\Utils;

/**
 * Fournit des helpers d'échappement et de nettoyage.
 */
final class Sanitizer
{
    /**
     * Échappe une chaîne pour un affichage HTML sûr.
     *
     * @param string|null $value Valeur à échapper.
     *
     * @return string Chaîne échappée (guillemets simples et doubles inclus).
     */
    public static function escape(?string $value): string
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }

    /**
     * Nettoie une chaîne destinée à être stockée (suppression des espaces
     * superflus en début et fin).
     *
     * @param string $value Valeur à nettoyer.
     *
     * @return string
     */
    public static function text(string $value): string
    {
        return trim($value);
    }

    /**
     * Nettoie une adresse e-mail.
     *
     * @param string $value Adresse à nettoyer.
     *
     * @return string
     */
    public static function email(string $value): string
    {
        $clean = filter_var(trim($value), FILTER_SANITIZE_EMAIL);

        return $clean === false ? '' : $clean;
    }
}
