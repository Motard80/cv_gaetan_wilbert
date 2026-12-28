<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : CreateAdminSchema.php
 *  Rôle     : Création du schéma d'authentification de l'administration.
 *  Couche   : Database / Migrations
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\Connection;
use App\Database\MigrationInterface;

/**
 * Migration créant la table des comptes administrateurs.
 */
final class CreateAdminSchema implements MigrationInterface
{
    /**
     * {@inheritDoc}
     */
    public function version(): string
    {
        return '20260601000002';
    }

    /**
     * {@inheritDoc}
     */
    public function description(): string
    {
        return 'Création de la table des comptes administrateurs';
    }

    /**
     * {@inheritDoc}
     */
    public function up(Connection $connection): void
    {
        // Le mot de passe n'est jamais stocké en clair : seul son empreinte
        // (password_hash) est conservée.
        $connection->pdo()->exec(
            'CREATE TABLE admin_users (
                id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
                email                VARCHAR(255) NOT NULL,
                password_hash        VARCHAR(255) NOT NULL,
                must_change_password TINYINT      NOT NULL DEFAULT 1,
                last_login_at        DATETIME     NULL,
                created_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_admin_users_email (email),
                CONSTRAINT chk_admin_users_must_change CHECK (must_change_password IN (0, 1))
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }
}
