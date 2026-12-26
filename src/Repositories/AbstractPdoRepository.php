<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AbstractPdoRepository.php
 *  Rôle     : Base abstraite des dépôts relationnels (PDO).
 *  Couche   : Repositories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Factorise ce qui est commun à tous les dépôts reposant sur la base de
 *  données : accès à la connexion, comptage et suppression génériques. Aucune
 *  logique métier ne figure ici : ces dépôts ne font qu'accéder aux données.
 *  Toutes les requêtes passent par des requêtes préparées.
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\CrudRepositoryInterface;
use App\Database\Connection;
use PDOStatement;

/**
 * Implémentation de base d'un dépôt relationnel.
 */
abstract class AbstractPdoRepository implements CrudRepositoryInterface
{
    /**
     * @param Connection $connection Connexion à la base de données.
     */
    public function __construct(
        protected readonly Connection $connection,
    ) {
    }

    /**
     * Retourne le nom de la table principale du dépôt.
     *
     * @return string
     */
    abstract protected function table(): string;

    /**
     * {@inheritDoc}
     */
    public function count(): int
    {
        $row = $this->connection->fetchOne(sprintf('SELECT COUNT(*) AS total FROM %s', $this->table()));

        return (int) ($row['total'] ?? 0);
    }

    /**
     * {@inheritDoc}
     */
    public function delete(int $id): bool
    {
        $statement = $this->execute(
            sprintf('DELETE FROM %s WHERE id = :id', $this->table()),
            ['id' => $id]
        );

        return $statement->rowCount() > 0;
    }

    /**
     * Exécute une requête préparée (raccourci vers la connexion).
     *
     * @param string               $sql    Requête SQL.
     * @param array<string, mixed> $params Paramètres liés.
     *
     * @return PDOStatement
     */
    protected function execute(string $sql, array $params = []): PDOStatement
    {
        return $this->connection->execute($sql, $params);
    }

    /**
     * Retourne toutes les lignes d'une requête préparée.
     *
     * @param string               $sql    Requête SQL.
     * @param array<string, mixed> $params Paramètres liés.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function rows(string $sql, array $params = []): array
    {
        return $this->connection->fetchAll($sql, $params);
    }

    /**
     * Retourne la première ligne d'une requête préparée.
     *
     * @param string               $sql    Requête SQL.
     * @param array<string, mixed> $params Paramètres liés.
     *
     * @return array<string, mixed>|null
     */
    protected function row(string $sql, array $params = []): ?array
    {
        return $this->connection->fetchOne($sql, $params);
    }

    /**
     * Insère une ligne et retourne l'identifiant généré.
     *
     * @param string               $sql    Requête INSERT.
     * @param array<string, mixed> $params Paramètres liés.
     *
     * @return int
     */
    protected function insertRow(string $sql, array $params = []): int
    {
        return $this->connection->insert($sql, $params);
    }

    /**
     * Retourne l'horodatage courant au format SQL.
     *
     * @return string
     */
    protected function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
