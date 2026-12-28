<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Config.php
 *  Rôle     : Accès centralisé à la configuration (notation pointée).
 *  Couche   : Utils
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Utils;

/**
 * Charge et expose la configuration applicative.
 *
 * La configuration est chargée une seule fois puis accessible partout via une
 * clé en notation pointée (ex. « paths.views »).
 */
final class Config
{
    /**
     * Valeurs de configuration chargées.
     *
     * @var array<string, mixed>
     */
    private static array $items = [];

    /**
     * Charge un fichier de configuration PHP retournant un tableau.
     *
     * @param string $filePath Chemin absolu du fichier de configuration.
     *
     * @return void
     *
     * @throws \RuntimeException Si le fichier est introuvable.
     */
    public static function load(string $filePath): void
    {
        if (!is_file($filePath)) {
            throw new \RuntimeException(sprintf('Fichier de configuration introuvable : %s', $filePath));
        }

        /** @var array<string, mixed> $config */
        $config = require $filePath;
        self::$items = $config;
    }

    /**
     * Lit une valeur de configuration par clé (notation pointée).
     *
     * @param string $key     Clé (ex. « paths.database » ou « debug »).
     * @param mixed  $default Valeur retournée si la clé est absente.
     *
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value    = self::$items;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * Retourne l'intégralité de la configuration.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return self::$items;
    }
}
