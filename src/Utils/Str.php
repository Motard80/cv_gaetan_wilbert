<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Str.php
 *  Rôle     : Helpers de manipulation de chaînes.
 *  Couche   : Utils
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Utils;

/**
 * Boîte à outils pour les chaînes de caractères.
 */
final class Str
{
    /**
     * Convertit une chaîne en identifiant lisible (« slug »).
     *
     * @param string $value Chaîne source.
     *
     * @return string
     */
    public static function slug(string $value): string
    {
        // Translittération (intl) puis remplacement de tout ce qui n'est pas
        // alphanumérique par un tiret.
        $value = transliterator_transliterate('Any-Latin; Latin-ASCII', $value) ?: $value;
        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';

        return trim($value, '-');
    }

    /**
     * Tronque une chaîne à une longueur donnée en ajoutant une ellipse.
     *
     * @param string $value  Chaîne source.
     * @param int    $length Longueur maximale (hors ellipse).
     * @param string $end    Suffixe ajouté en cas de troncature.
     *
     * @return string
     */
    public static function limit(string $value, int $length, string $end = '…'): string
    {
        if (mb_strlen($value) <= $length) {
            return $value;
        }

        return rtrim(mb_substr($value, 0, $length)) . $end;
    }

    /**
     * Indique si une chaîne contient un fragment donné.
     *
     * @param string $haystack Chaîne dans laquelle chercher.
     * @param string $needle   Fragment recherché.
     *
     * @return bool
     */
    public static function contains(string $haystack, string $needle): bool
    {
        return $needle !== '' && str_contains($haystack, $needle);
    }
}
