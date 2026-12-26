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
                id         INTEGER PRIMARY KEY AUTOINCREMENT,
                nom        TEXT    NOT NULL,
                parent_id  INTEGER REFERENCES categories(id) ON DELETE RESTRICT,
                type       TEXT    NOT NULL CHECK (type IN (\'competence\', \'loisir\')),
                position   INTEGER NOT NULL DEFAULT 0,
                created_at TEXT    NOT NULL DEFAULT (datetime(\'now\')),
                updated_at TEXT    NOT NULL DEFAULT (datetime(\'now\'))
            )'
        );

        // Unicité stricte des noms, distinguant racines et sous-catégories.
        $pdo->exec(
            'CREATE UNIQUE INDEX uniq_categories_racine
                ON categories (nom, type) WHERE parent_id IS NULL'
        );
        $pdo->exec(
            'CREATE UNIQUE INDEX uniq_categories_enfant
                ON categories (nom, parent_id) WHERE parent_id IS NOT NULL'
        );
        $pdo->exec('CREATE INDEX idx_categories_parent ON categories (parent_id)');
        $pdo->exec('CREATE INDEX idx_categories_type ON categories (type)');

        // --- Compétences ------------------------------------------------------
        $pdo->exec(
            'CREATE TABLE skills (
                id                INTEGER PRIMARY KEY AUTOINCREMENT,
                nom               TEXT    NOT NULL,
                niveau            INTEGER NOT NULL CHECK (niveau BETWEEN 1 AND 5),
                info              TEXT,
                categorie_id      INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
                sous_categorie_id INTEGER REFERENCES categories(id) ON DELETE RESTRICT,
                position          INTEGER NOT NULL DEFAULT 0,
                created_at        TEXT    NOT NULL DEFAULT (datetime(\'now\')),
                updated_at        TEXT    NOT NULL DEFAULT (datetime(\'now\'))
            )'
        );
        $pdo->exec('CREATE INDEX idx_skills_categorie ON skills (categorie_id)');
        $pdo->exec('CREATE INDEX idx_skills_sous_categorie ON skills (sous_categorie_id)');

        // --- Expériences professionnelles ------------------------------------
        // La contrainte CHECK impose la cohérence entre la case « en cours » et
        // la présence facultative de la date de fin.
        $pdo->exec(
            'CREATE TABLE experiences (
                id           INTEGER PRIMARY KEY AUTOINCREMENT,
                poste        TEXT    NOT NULL,
                entreprise   TEXT    NOT NULL,
                localisation TEXT    NOT NULL,
                description  TEXT    NOT NULL,
                date_debut   TEXT    NOT NULL,
                date_fin     TEXT,
                en_cours     INTEGER NOT NULL DEFAULT 0 CHECK (en_cours IN (0, 1)),
                position     INTEGER NOT NULL DEFAULT 0,
                created_at   TEXT    NOT NULL DEFAULT (datetime(\'now\')),
                updated_at   TEXT    NOT NULL DEFAULT (datetime(\'now\')),
                CHECK ((en_cours = 1 AND date_fin IS NULL) OR (en_cours = 0 AND date_fin IS NOT NULL))
            )'
        );
        $pdo->exec('CREATE INDEX idx_experiences_debut ON experiences (date_debut)');

        // --- Loisirs ----------------------------------------------------------
        $pdo->exec(
            'CREATE TABLE hobbies (
                id                INTEGER PRIMARY KEY AUTOINCREMENT,
                nom               TEXT    NOT NULL,
                description       TEXT,
                categorie_id      INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
                sous_categorie_id INTEGER REFERENCES categories(id) ON DELETE RESTRICT,
                position          INTEGER NOT NULL DEFAULT 0,
                created_at        TEXT    NOT NULL DEFAULT (datetime(\'now\')),
                updated_at        TEXT    NOT NULL DEFAULT (datetime(\'now\'))
            )'
        );
        $pdo->exec('CREATE INDEX idx_hobbies_categorie ON hobbies (categorie_id)');
        $pdo->exec('CREATE INDEX idx_hobbies_sous_categorie ON hobbies (sous_categorie_id)');

        // --- Identité (ligne unique) -----------------------------------------
        $pdo->exec(
            'CREATE TABLE identity (
                id         INTEGER PRIMARY KEY CHECK (id = 1),
                nom        TEXT NOT NULL DEFAULT \'\',
                titre      TEXT NOT NULL DEFAULT \'\',
                adresse    TEXT NOT NULL DEFAULT \'\',
                telephone  TEXT NOT NULL DEFAULT \'\',
                email      TEXT NOT NULL DEFAULT \'\',
                resume     TEXT NOT NULL DEFAULT \'\',
                updated_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
            )'
        );
        // La ligne unique est créée dès la migration : l'édition fonctionne donc
        // toujours en UPDATE, jamais en insertion implicite.
        $pdo->exec('INSERT INTO identity (id) VALUES (1)');
    }
}
