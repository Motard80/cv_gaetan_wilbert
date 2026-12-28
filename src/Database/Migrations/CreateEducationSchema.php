<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : CreateEducationSchema.php
 *  Rôle     : Création du schéma des formations (table education).
 *  Couche   : Database / Migrations
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  La formation devient un contenu éditable depuis l'administration, au même
 *  titre que les compétences, les expériences et les loisirs. Les dates sont
 *  libres (texte) afin de rester tolérantes aux périodes non calendaires
 *  (« 2015 », « 2016 — 2018 », etc.) ; la description conserve une puce par
 *  ligne, comme les expériences professionnelles.
 */

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\Connection;
use App\Database\MigrationInterface;

/**
 * Migration créant la table des formations.
 */
final class CreateEducationSchema implements MigrationInterface
{
    /**
     * {@inheritDoc}
     */
    public function version(): string
    {
        return '20260601000004';
    }

    /**
     * {@inheritDoc}
     */
    public function description(): string
    {
        return 'Création de la table des formations (éducation)';
    }

    /**
     * {@inheritDoc}
     */
    public function up(Connection $connection): void
    {
        $connection->pdo()->exec(
            'CREATE TABLE education (
                id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
                diplome       VARCHAR(255) NOT NULL,
                etablissement VARCHAR(255) NOT NULL,
                localisation  VARCHAR(255) NOT NULL DEFAULT \'\',
                date_debut    VARCHAR(255) NOT NULL DEFAULT \'\',
                date_fin      VARCHAR(255) NOT NULL DEFAULT \'\',
                description   TEXT         NULL,
                position      INT          NOT NULL DEFAULT 0,
                created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_education_debut (date_debut)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }
}
