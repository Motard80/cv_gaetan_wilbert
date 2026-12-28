<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : CreateProjectSchema.php
 *  Rôle     : Création du schéma des projets (table projects).
 *  Couche   : Database / Migrations
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Les projets étaient auparavant définis dans le fichier statique
 *  data/cv.json ; ils deviennent un contenu éditable servi par la base de
 *  données. Les technologies sont conservées sous forme de texte (une par
 *  ligne), comme les puces de description des autres modules.
 */

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\Connection;
use App\Database\MigrationInterface;

/**
 * Migration créant la table des projets.
 */
final class CreateProjectSchema implements MigrationInterface
{
    /**
     * {@inheritDoc}
     */
    public function version(): string
    {
        return '20260601000005';
    }

    /**
     * {@inheritDoc}
     */
    public function description(): string
    {
        return 'Création de la table des projets';
    }

    /**
     * {@inheritDoc}
     */
    public function up(Connection $connection): void
    {
        $connection->pdo()->exec(
            'CREATE TABLE projects (
                id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nom          VARCHAR(255) NOT NULL,
                description  TEXT         NOT NULL DEFAULT (\'\'),
                technologies TEXT         NULL,
                lien         VARCHAR(255) NOT NULL DEFAULT \'\',
                position     INT          NOT NULL DEFAULT 0,
                created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_projects_position (position)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }
}
