<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : CreateContactMessageSchema.php
 *  Rôle     : Création du schéma des messages de contact (table contact_messages).
 *  Couche   : Database / Migrations
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Les messages du formulaire de contact étaient auparavant écrits dans des
 *  fichiers JSON individuels (data/messages/*.json) ; ils sont désormais
 *  persistés en base de données, comme l'ensemble du reste de l'application.
 */

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\Connection;
use App\Database\MigrationInterface;

/**
 * Migration créant la table des messages de contact.
 */
final class CreateContactMessageSchema implements MigrationInterface
{
    /**
     * {@inheritDoc}
     */
    public function version(): string
    {
        return '20260601000007';
    }

    /**
     * {@inheritDoc}
     */
    public function description(): string
    {
        return 'Création de la table des messages de contact';
    }

    /**
     * {@inheritDoc}
     */
    public function up(Connection $connection): void
    {
        $connection->pdo()->exec(
            'CREATE TABLE contact_messages (
                id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nom        VARCHAR(255) NOT NULL,
                email      VARCHAR(255) NOT NULL,
                sujet      VARCHAR(255) NOT NULL,
                message    TEXT         NOT NULL,
                date_envoi VARCHAR(255) NOT NULL,
                ip         VARCHAR(45)  NOT NULL DEFAULT \'\',
                created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_contact_messages_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }
}
