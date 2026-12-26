<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : CrudRepositoryInterface.php
 *  Rôle     : Contrat commun aux dépôts gérant des collections d'entités.
 *  Couche   : Contracts
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Contracts;

use App\Core\AbstractModel;

/**
 * Contrat mis en œuvre par les dépôts relationnels servant des collections.
 *
 * Les services manipulent ce contrat pour les opérations communes (lecture par
 * identifiant, suppression, comptage) sans connaître la source de données.
 */
interface CrudRepositoryInterface
{
    /**
     * Retourne une entité par son identifiant.
     *
     * @param int $id Identifiant de l'entité.
     *
     * @return AbstractModel|null Entité trouvée ou null.
     */
    public function find(int $id): ?AbstractModel;

    /**
     * Supprime une entité par son identifiant.
     *
     * @param int $id Identifiant de l'entité.
     *
     * @return bool Vrai si une ligne a été supprimée.
     */
    public function delete(int $id): bool;

    /**
     * Compte les enregistrements gérés par le dépôt.
     *
     * @return int
     */
    public function count(): int;
}
