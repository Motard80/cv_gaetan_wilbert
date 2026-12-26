<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : RepositoryInterface.php
 *  Rôle     : Contrat commun à tous les dépôts de données.
 *  Couche   : Contracts
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Les services reçoivent un RepositoryInterface par injection : ils ne
 *  dépendent donc jamais d'une source de données concrète (fichier JSON ici,
 *  mais demain base de données).
 */

declare(strict_types=1);

namespace App\Contracts;

/**
 * Contrat d'accès aux données.
 */
interface RepositoryInterface
{
    /**
     * Retourne l'ensemble des données du dépôt.
     *
     * @return array<string, mixed> Données sous forme de tableau associatif.
     */
    public function all(): array;

    /**
     * Persiste un jeu de données dans le dépôt.
     *
     * @param array<string, mixed> $data Données à enregistrer.
     *
     * @return bool Vrai si l'écriture a réussi.
     */
    public function save(array $data): bool;

    /**
     * Compte les enregistrements principaux gérés par le dépôt.
     *
     * @return int
     */
    public function count(): int;
}
