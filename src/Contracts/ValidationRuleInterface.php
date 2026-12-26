<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : ValidationRuleInterface.php
 *  Rôle     : Contrat commun à toutes les règles de validation.
 *  Couche   : Contracts
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Contracts;

/**
 * Contrat implémenté par toutes les règles de validation.
 *
 * Le validateur parcourt une collection d'objets ValidationRuleInterface et
 * invoque la même méthode « validate() » sur chacun d'eux (polymorphisme).
 */
interface ValidationRuleInterface
{
    /**
     * Valide une valeur.
     *
     * @param mixed $value Valeur à contrôler.
     *
     * @return string|null Message d'erreur si la valeur est invalide, null sinon.
     */
    public function validate(mixed $value): ?string;

    /**
     * Retourne le nom du champ auquel la règle s'applique.
     *
     * @return string
     */
    public function getName(): string;
}
