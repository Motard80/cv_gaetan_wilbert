<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : CreateLanguageSchema.php
 *  Rôle     : Création du schéma des langues (table languages).
 *  Couche   : Database / Migrations
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Les langues étaient auparavant définies dans le fichier statique
 *  data/cv.json ; elles deviennent un contenu éditable servi par la base.
 */

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\Connection;
use App\Database\MigrationInterface;

/**
 * Migration créant la table des langues.
 */
final class CreateLanguageSchema implements MigrationInterface
{
    /**
     * {@inheritDoc}
     */
    public function version(): string
    {
        return '20260601000006';
    }

    /**
     * {@inheritDoc}
     */
    public function description(): string
    {
        return 'Création de la table des langues';
    }

    /**
     * {@inheritDoc}
     */
    public function up(Connection $connection): void
    {
        $connection->pdo()->exec(
            'CREATE TABLE languages (
                id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nom        VARCHAR(255) NOT NULL,
                niveau     VARCHAR(255) NOT NULL DEFAULT \'\',
                position   INT          NOT NULL DEFAULT 0,
                created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_languages_position (position)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }
}
