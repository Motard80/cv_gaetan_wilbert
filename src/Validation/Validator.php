<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Validator.php
 *  Rôle     : Orchestrateur de règles de validation.
 *  Couche   : Validation
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le validateur ignore la nature exacte des règles : il ne connaît que
 *  l'interface ValidationRuleInterface et invoque « validate() » sur chacune.
 */

declare(strict_types=1);

namespace App\Validation;

use App\Contracts\ValidationRuleInterface;

/**
 * Accumule des règles par champ et valide un jeu de données.
 */
final class Validator
{
    /**
     * Règles indexées par nom de champ.
     *
     * @var array<string, array<int, ValidationRuleInterface>>
     */
    private array $rules = [];

    /**
     * Erreurs détectées lors du dernier passage (premier message par champ).
     *
     * @var array<string, string>
     */
    private array $errors = [];

    /**
     * Ajoute une ou plusieurs règles à un champ.
     *
     * @param string                      $field Nom du champ.
     * @param ValidationRuleInterface     ...$rules Règles à appliquer.
     *
     * @return self
     */
    public function add(string $field, ValidationRuleInterface ...$rules): self
    {
        $this->rules[$field] = array_merge($this->rules[$field] ?? [], $rules);

        return $this;
    }

    /**
     * Valide un jeu de données et mémorise les erreurs.
     *
     * @param array<string, mixed> $data Données à valider.
     *
     * @return bool Vrai si toutes les règles passent.
     */
    public function validate(array $data): bool
    {
        $this->errors = [];

        foreach ($this->rules as $field => $rules) {
            $value = $data[$field] ?? '';

            foreach ($rules as $rule) {
                // Appel polymorphe : chaque règle implémente validate().
                $message = $rule->validate($value);

                if ($message !== null) {
                    // On conserve le premier message par champ pour l'affichage.
                    $this->errors[$field] = $message;
                    break;
                }
            }
        }

        return $this->errors === [];
    }

    /**
     * Indique si le dernier passage s'est déroulé sans erreur.
     *
     * @return bool
     */
    public function isValid(): bool
    {
        return $this->errors === [];
    }

    /**
     * Retourne les erreurs détectées (un message par champ).
     *
     * @return array<string, string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Retourne le premier message d'erreur d'un champ.
     *
     * @param string $field Nom du champ.
     *
     * @return string|null
     */
    public function getError(string $field): ?string
    {
        return $this->errors[$field] ?? null;
    }
}
