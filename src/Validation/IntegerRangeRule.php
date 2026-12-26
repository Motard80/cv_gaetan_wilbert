<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : IntegerRangeRule.php
 *  Rôle     : Règle de validation « entier borné ».
 *  Couche   : Validation
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Utilisée notamment pour le niveau de maîtrise des compétences (1 à 5).
 */

declare(strict_types=1);

namespace App\Validation;

/**
 * Vérifie qu'un champ contient un entier compris entre deux bornes incluses.
 */
final class IntegerRangeRule extends AbstractRule
{
    /**
     * @param string $field   Nom du champ contrôlé.
     * @param string $message Message d'erreur.
     * @param int    $min     Borne minimale (incluse).
     * @param int    $max     Borne maximale (incluse).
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
        $raw = trim((string) $value);

        // Un champ vide est traité par une autre règle (RequiredRule).
        if ($raw === '') {
            return null;
        }

        // Le motif garantit une valeur entière (pas de décimale, pas de texte).
        if (preg_match('/^-?\d+$/', $raw) !== 1) {
            return $this->errorMessage();
        }

        $number = (int) $raw;

        if ($number < $this->min || $number > $this->max) {
            return $this->errorMessage();
        }

        return null;
    }
}
