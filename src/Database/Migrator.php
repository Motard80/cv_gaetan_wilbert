<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Migrator.php
 *  Rôle     : Exécution automatique des migrations de schéma.
 *  Couche   : Database
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Au premier lancement, la table d'historique est créée puis chaque migration
 *  non encore appliquée est exécutée dans une transaction. Les lancements
 *  suivants ne rejouent rien : c'est le mécanisme de mise à jour automatique de
 *  la structure de la base, sans intervention manuelle.
 */

declare(strict_types=1);

namespace App\Database;

/**
 * Applique les migrations manquantes et journalise l'historique.
 */
final class Migrator
{
    /**
     * Nom de la table d'historique des migrations.
     *
     * @var string
     */
    private const HISTORY_TABLE = 'schema_migrations';

    /**
     * @param Connection                  $connection Connexion à la base.
     * @param array<int, MigrationInterface> $migrations Migrations à appliquer.
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly array $migrations,
    ) {
    }

    /**
     * Applique toutes les migrations non encore enregistrées.
     *
     * @return array<int, string> Versions effectivement appliquées durant l'appel.
     */
    public function migrate(): array
    {
        $this->ensureHistoryTable();

        $applied  = $this->appliedVersions();
        $executed = [];

        foreach ($this->migrations as $migration) {
            if (in_array($migration->version(), $applied, true)) {
                continue;
            }

            $this->connection->beginTransaction();

            try {
                $migration->up($this->connection);
                $this->record($migration);
                $this->connection->commit();
            } catch (\Throwable $exception) {
                $this->connection->rollBack();

                throw $exception;
            }

            $executed[] = $migration->version();
        }

        return $executed;
    }

    /**
     * Retourne les versions déjà appliquées.
     *
     * @return array<int, string>
     */
    private function appliedVersions(): array
    {
        $rows = $this->connection->fetchAll(
            sprintf('SELECT version FROM %s', self::HISTORY_TABLE)
        );

        return array_map(static fn (array $row): string => (string) $row['version'], $rows);
    }

    /**
     * Crée la table d'historique si elle n'existe pas.
     *
     * @return void
     */
    private function ensureHistoryTable(): void
    {
        $this->connection->pdo()->exec(
            sprintf(
                'CREATE TABLE IF NOT EXISTS %s (
                    version     TEXT PRIMARY KEY,
                    description TEXT NOT NULL,
                    applied_at  TEXT NOT NULL DEFAULT (datetime(\'now\'))
                )',
                self::HISTORY_TABLE
            )
        );
    }

    /**
     * Enregistre une migration appliquée dans l'historique.
     *
     * @param MigrationInterface $migration Migration appliquée.
     *
     * @return void
     */
    private function record(MigrationInterface $migration): void
    {
        $this->connection->execute(
            sprintf('INSERT INTO %s (version, description) VALUES (:version, :description)', self::HISTORY_TABLE),
            [
                'version'     => $migration->version(),
                'description' => $migration->description(),
            ]
        );
    }
}
