<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Connection.php
 *  Rôle     : Connexion PDO à la base de données (SQLite) + helpers d'accès.
 *  Couche   : Database
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Cette classe centralise l'unique connexion PDO de l'application. Elle active
 *  systématiquement les clés étrangères et le mode WAL, et n'expose que des
 *  méthodes sûres s'appuyant exclusivement sur des requêtes préparées : aucune
 *  donnée utilisateur n'est jamais concaténée dans du SQL (protection contre
 *  les injections SQL).
 */

declare(strict_types=1);

namespace App\Database;

use PDO;
use PDOStatement;

/**
 * Enveloppe fine autour de PDO pour SQLite.
 *
 * La connexion est établie paresseusement (au premier accès) afin que les
 * pages qui n'utilisent pas la base ne l'ouvrent pas inutilement.
 */
final class Connection
{
    /**
     * Connexion PDO partagée (null tant qu'elle n'a pas été demandée).
     *
     * @var PDO|null
     */
    private ?PDO $pdo = null;

    /**
     * @param string $databasePath Chemin absolu du fichier de base SQLite.
     */
    public function __construct(
        private readonly string $databasePath,
    ) {
    }

    /**
     * Retourne la connexion PDO, en l'ouvrant si nécessaire.
     *
     * @return PDO
     *
     * @throws \RuntimeException Si la connexion ne peut pas être établie.
     */
    public function pdo(): PDO
    {
        if ($this->pdo === null) {
            $this->connect();
        }

        /** @var PDO $pdo */
        $pdo = $this->pdo;

        return $pdo;
    }

    /**
     * Ferme la connexion en cours, libérant le fichier et ses verrous.
     *
     * La connexion est rétablie automatiquement au prochain appel à pdo().
     * Utilisé notamment lors du nettoyage des ressources (tests).
     *
     * @return void
     */
    public function close(): void
    {
        $this->pdo = null;
    }

    /**
     * Exécute une requête préparée et retourne le statement résultant.
     *
     * @param string               $sql    Requête SQL avec marqueurs nommés/positionnels.
     * @param array<string, mixed> $params Paramètres liés à la requête.
     *
     * @return PDOStatement
     */
    public function execute(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->pdo()->prepare($sql);
        $statement->execute($params);

        return $statement;
    }

    /**
     * Exécute une requête préparée et retourne toutes les lignes.
     *
     * @param string               $sql    Requête SQL.
     * @param array<string, mixed> $params Paramètres liés.
     *
     * @return array<int, array<string, mixed>> Lignes associatives.
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        /** @var array<int, array<string, mixed>> $rows */
        $rows = $this->execute($sql, $params)->fetchAll();

        return $rows;
    }

    /**
     * Exécute une requête préparée et retourne la première ligne.
     *
     * @param string               $sql    Requête SQL.
     * @param array<string, mixed> $params Paramètres liés.
     *
     * @return array<string, mixed>|null Ligne associative ou null.
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->execute($sql, $params)->fetch();

        /** @var array<string, mixed>|false $row */
        return $row === false ? null : $row;
    }

    /**
     * Insère une ligne et retourne l'identifiant généré.
     *
     * @param string               $sql    Requête INSERT.
     * @param array<string, mixed> $params Paramètres liés.
     *
     * @return int Identifiant de la ligne créée.
     */
    public function insert(string $sql, array $params = []): int
    {
        $this->execute($sql, $params);

        return (int) $this->pdo()->lastInsertId();
    }

    /**
     * Démarre une transaction.
     *
     * @return void
     */
    public function beginTransaction(): void
    {
        $this->pdo()->beginTransaction();
    }

    /**
     * Valide la transaction en cours.
     *
     * @return void
     */
    public function commit(): void
    {
        $this->pdo()->commit();
    }

    /**
     * Annule la transaction en cours.
     *
     * @return void
     */
    public function rollBack(): void
    {
        if ($this->pdo()->inTransaction()) {
            $this->pdo()->rollBack();
        }
    }

    /**
     * Ouvre la connexion SQLite et configure la session.
     *
     * @return void
     *
     * @throws \RuntimeException Si le dossier ou la base sont inaccessibles.
     */
    private function connect(): void
    {
        $directory = dirname($this->databasePath);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException(sprintf('Impossible de créer le dossier de données : %s', $directory));
        }

        $pdo = new PDO('sqlite:' . $this->databasePath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        // Les requêtes préparées natives évitent toute interpolation côté émulation.
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

        // Contraintes d'intégrité référentielle obligatoires en SQLite.
        $pdo->exec('PRAGMA foreign_keys = ON');
        // Journalisation WAL : meilleure concurrence en lecture/écriture.
        $pdo->exec('PRAGMA journal_mode = WAL');
        // Attente en cas de verrou transitoire.
        $pdo->exec('PRAGMA busy_timeout = 5000');

        $this->pdo = $pdo;
    }
}
