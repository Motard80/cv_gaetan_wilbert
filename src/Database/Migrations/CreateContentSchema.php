<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : CreateContentSchema.php
 *  Rôle     : Création du schéma des contenus (catégories, compétences,
 *             expériences, loisirs, identité).
 *  Couche   : Database / Migrations
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Toutes les relations sont matérialisées par des clés étrangères avec
 *  ON DELETE RESTRICT : la suppression d'une catégorie référencée est donc
 *  interdite au niveau de la base, ce qui garantit l'absence d'enregistrements
 *  orphelins. Les contraintes CHECK verrouillent les formats sensibles
 *  (niveau de maîtrise, cohérence « en cours » / date de fin).
 */

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\Connection;
use App\Database\MigrationInterface;

/**
 * Migration initiale du contenu éditorial du site.
 */
final class CreateContentSchema implements MigrationInterface
{
    /**
     * {@inheritDoc}
     */
    public function version(): string
    {
        return '20260601000001';
    }

    /**
     * {@inheritDoc}
     */
    public function description(): string
    {
        return 'Création des tables de contenu (catégories, compétences, expériences, loisirs, identité)';
    }

    /**
     * {@inheritDoc}
     */
    public function up(Connection $connection): void
    {
        $pdo = $connection->pdo();

        // --- Catégories / sous-catégories (table auto-référencée) -------------
        // Une catégorie de premier niveau possède parent_id NULL ; une
        // sous-catégorie référence sa catégorie parente. Le champ « type »
        // indique le module concerné (compétence ou loisir) : le système de
        // classement est ainsi partagé entre les deux modules.
        $pdo->exec(
            'CREATE TABLE categories (
                id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nom        VARCHAR(255) NOT NULL,
                parent_id  INT UNSIGNED NULL,
                type       VARCHAR(20)  NOT NULL,
                position   INT          NOT NULL DEFAULT 0,
                created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_categories_parent (parent_id),
                KEY idx_categories_type (type),
                CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id)
                    REFERENCES categories (id) ON DELETE RESTRICT,
                CONSTRAINT chk_categories_type CHECK (type IN (\'competence\', \'loisir\'))
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        // Unicité stricte des noms, distinguant racines et sous-catégories.
        // MySQL ne gérant pas les index partiels, l'unicité est obtenue par des
        // index fonctionnels : l'expression vaut NULL hors de la portée visée
        // (les valeurs NULL n'entrent pas dans la contrainte d'unicité).
        $pdo->exec(
            'CREATE UNIQUE INDEX uniq_categories_racine
                ON categories (
                    (CASE WHEN parent_id IS NULL THEN nom ELSE NULL END),
                    (CASE WHEN parent_id IS NULL THEN type ELSE NULL END)
                )'
        );
        $pdo->exec(
            'CREATE UNIQUE INDEX uniq_categories_enfant
                ON categories (
                    (CASE WHEN parent_id IS NOT NULL THEN nom ELSE NULL END),
                    (CASE WHEN parent_id IS NOT NULL THEN parent_id ELSE NULL END)
                )'
        );

        // --- Compétences ------------------------------------------------------
        $pdo->exec(
            'CREATE TABLE skills (
                id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nom               VARCHAR(255) NOT NULL,
                niveau            TINYINT      NOT NULL,
                info              TEXT         NULL,
                categorie_id      INT UNSIGNED NOT NULL,
                sous_categorie_id INT UNSIGNED NULL,
                position          INT          NOT NULL DEFAULT 0,
                created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_skills_categorie (categorie_id),
                KEY idx_skills_sous_categorie (sous_categorie_id),
                CONSTRAINT fk_skills_categorie FOREIGN KEY (categorie_id)
                    REFERENCES categories (id) ON DELETE RESTRICT,
                CONSTRAINT fk_skills_sous_categorie FOREIGN KEY (sous_categorie_id)
                    REFERENCES categories (id) ON DELETE RESTRICT,
                CONSTRAINT chk_skills_niveau CHECK (niveau BETWEEN 1 AND 5)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        // --- Expériences professionnelles ------------------------------------
        // La contrainte CHECK impose la cohérence entre la case « en cours » et
        // la présence facultative de la date de fin.
        $pdo->exec(
            'CREATE TABLE experiences (
                id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
                poste        VARCHAR(255) NOT NULL,
                entreprise   VARCHAR(255) NOT NULL,
                localisation VARCHAR(255) NOT NULL,
                description  TEXT         NOT NULL,
                date_debut   VARCHAR(255) NOT NULL,
                date_fin     VARCHAR(255) NULL,
                en_cours     TINYINT      NOT NULL DEFAULT 0,
                position     INT          NOT NULL DEFAULT 0,
                created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_experiences_debut (date_debut),
                CONSTRAINT chk_experiences_en_cours CHECK (en_cours IN (0, 1)),
                CONSTRAINT chk_experiences_dates CHECK (
                    (en_cours = 1 AND date_fin IS NULL) OR (en_cours = 0 AND date_fin IS NOT NULL)
                )
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        // --- Loisirs ----------------------------------------------------------
        $pdo->exec(
            'CREATE TABLE hobbies (
                id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
                nom               VARCHAR(255) NOT NULL,
                description       TEXT         NULL,
                categorie_id      INT UNSIGNED NOT NULL,
                sous_categorie_id INT UNSIGNED NULL,
                position          INT          NOT NULL DEFAULT 0,
                created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_hobbies_categorie (categorie_id),
                KEY idx_hobbies_sous_categorie (sous_categorie_id),
                CONSTRAINT fk_hobbies_categorie FOREIGN KEY (categorie_id)
                    REFERENCES categories (id) ON DELETE RESTRICT,
                CONSTRAINT fk_hobbies_sous_categorie FOREIGN KEY (sous_categorie_id)
                    REFERENCES categories (id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        // --- Identité (ligne unique) -----------------------------------------
        $pdo->exec(
            'CREATE TABLE identity (
                id         INT UNSIGNED NOT NULL,
                nom        VARCHAR(255) NOT NULL DEFAULT \'\',
                titre      VARCHAR(255) NOT NULL DEFAULT \'\',
                adresse    VARCHAR(255) NOT NULL DEFAULT \'\',
                telephone  VARCHAR(255) NOT NULL DEFAULT \'\',
                email      VARCHAR(255) NOT NULL DEFAULT \'\',
                resume     TEXT         NOT NULL DEFAULT (\'\'),
                updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                CONSTRAINT chk_identity_singleton CHECK (id = 1)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        // La ligne unique est créée dès la migration : l'édition fonctionne donc
        // toujours en UPDATE, jamais en insertion implicite.
        $pdo->exec('INSERT INTO identity (id) VALUES (1)');
    }
}
