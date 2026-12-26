<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : InListRule.php
 *  Rôle     : Règle de validation « valeur appartenant à une liste ».
 *  Couche   : Validation
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Garantit qu'une valeur soumise fait partie d'un ensemble fini autorisé
 *  (par exemple le type d'une catégorie : « competence » ou « loisir »).
 */

declare(strict_types=1);

namespace App\Validation;

/**
 * Vérifie qu'un champ contient l'une des valeurs autorisées.
 */
final class InListRule extends AbstractRule
{
    /**
     * @param string       $field   Nom du champ contrôlé.
     * @param string       $message Message d'erreur.
     * @param array<int, string> $allowed Valeurs autorisées.
     */
    public function __construct(
        string $field,
        string $message,
        private readonly array $allowed,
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

        if (!in_array($raw, $this->allowed, true)) {
            return $this->errorMessage();
        }

        return null;
    }
}
