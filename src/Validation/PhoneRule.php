<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : PhoneRule.php
 *  Rôle     : Règle de validation « numéro de téléphone ».
 *  Couche   : Validation
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  La règle accepte volontairement les formes internationale et nationale :
 *  chiffres, espaces, points, tirets, parenthèses et un éventuel « + ». Elle
 *  exige un nombre minimal de chiffres afin d'écarter les saisies fantaisistes.
 */

declare(strict_types=1);

namespace App\Validation;

/**
 * Vérifie qu'un champ contient un numéro de téléphone plausible.
 */
final class PhoneRule extends AbstractRule
{
    /**
     * Nombre minimal de chiffres exigés.
     *
     * @var int
     */
    private const MIN_DIGITS = 8;

    /**
     * Nombre maximal de chiffres admis.
     *
     * @var int
     */
    private const MAX_DIGITS = 15;

    /**
     * {@inheritDoc}
     */
    public function validate(mixed $value): ?string
    {
        $phone = trim((string) $value);

        // Un champ vide est traité par une autre règle (RequiredRule).
        if ($phone === '') {
            return null;
        }

        // Seuls ces caractères sont admis dans un numéro.
        if (preg_match('/^[0-9+().\- ]+$/', $phone) !== 1) {
            return $this->errorMessage();
        }

        $digits = preg_replace('/\D/', '', $phone) ?? '';
        $length = strlen($digits);

        if ($length < self::MIN_DIGITS || $length > self::MAX_DIGITS) {
            return $this->errorMessage();
        }

        return null;
    }
}
