<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : RequiredRule.php
 *  Rôle     : Règle de validation « champ obligatoire ».
 *  Couche   : Validation
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Validation;

/**
 * Vérifie qu'un champ n'est pas vide.
 */
final class RequiredRule extends AbstractRule
{
    /**
     * {@inheritDoc}
     */
    public function validate(mixed $value): ?string
    {
        if (trim((string) $value) === '') {
            return $this->errorMessage();
        }

        return null;
    }
}
