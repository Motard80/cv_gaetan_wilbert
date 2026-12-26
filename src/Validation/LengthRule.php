<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : LengthRule.php
 *  Rôle     : Règle de validation « longueur bornée ».
 *  Couche   : Validation
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Validation;

/**
 * Vérifie qu'un champ respecte une longueur comprise entre deux bornes.
 */
final class LengthRule extends AbstractRule
{
    /**
     * @param string $field   Nom du champ contrôlé.
     * @param string $message Message d'erreur.
     * @param int    $min     Longueur minimale (incluse).
     * @param int    $max     Longueur maximale (incluse).
     */
    public function __construct(
        string $field,
        string $message,
        private readonly int $min,
        private readonly int $max,
    ) {
        parent::__construct($field, $message);
    }

    /**
     * {@inheritDoc}
     */
    public function validate(mixed $value): ?string
    {
        $text = trim((string) $value);

        // Une valeur vide est ignorée ici (gérée par RequiredRule).
        if ($text === '') {
            return null;
        }

        $length = mb_strlen($text);

        if ($length < $this->min || $length > $this->max) {
            return $this->errorMessage();
        }

        return null;
    }
}
