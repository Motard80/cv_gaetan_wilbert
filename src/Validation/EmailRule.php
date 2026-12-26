<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : EmailRule.php
 *  Rôle     : Règle de validation « adresse e-mail ».
 *  Couche   : Validation
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Validation;

/**
 * Vérifie qu'un champ contient une adresse e-mail valide.
 */
final class EmailRule extends AbstractRule
{
    /**
     * {@inheritDoc}
     */
    public function validate(mixed $value): ?string
    {
        $email = trim((string) $value);

        // Un champ vide n'est pas du ressort de cette règle : la règle
        // RequiredRule s'en charge le cas échéant.
        if ($email === '') {
            return null;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $this->errorMessage();
        }

        return null;
    }
}
