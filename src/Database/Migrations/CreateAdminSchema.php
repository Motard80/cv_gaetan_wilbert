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
                id                   INTEGER PRIMARY KEY AUTOINCREMENT,
                email                TEXT    NOT NULL UNIQUE,
                password_hash        TEXT    NOT NULL,
                must_change_password INTEGER NOT NULL DEFAULT 1 CHECK (must_change_password IN (0, 1)),
                last_login_at        TEXT,
                created_at           TEXT    NOT NULL DEFAULT (datetime(\'now\'))
            )'
        );
    }
}
