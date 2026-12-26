<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AbstractRule.php
 *  Rôle     : Base abstraite des règles de validation.
 *  Couche   : Validation
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Validation;

use App\Contracts\ValidationRuleInterface;

/**
 * Factorise ce qui est commun à toutes les règles : le champ visé et le
 * message d'erreur personnalisable.
 */
abstract class AbstractRule implements ValidationRuleInterface
{
    /**
     * @param string $field   Nom du champ contrôlé.
     * @param string $message Message d'erreur retourné en cas d'échec.
     */
    public function __construct(
        protected readonly string $field,
        protected readonly string $message,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function getName(): string
    {
        return $this->field;
    }

    /**
     * Retourne le message d'erreur configuré.
     *
     * @return string
     */
    protected function errorMessage(): string
    {
        return $this->message;
    }
}
