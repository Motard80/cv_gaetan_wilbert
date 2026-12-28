<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AddEducationEnCoursColumn.php
 *  Rôle     : Ajout du statut « en cours » à la table education.
 *  Couche   : Database / Migrations
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le statut « en cours » est un booléen (0 = terminée, 1 = en cours) : il suit
 *  le même modèle que les expériences professionnelles. Lorsqu'une formation est
 *  en cours, la date de fin n'est plus enregistrée. Les formations existantes,
 *  créées avant l'ajout du champ, sont considérées comme terminées (0). Un index
 *  accélère le filtrage par statut.
 */

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\Connection;
use App\Database\MigrationInterface;

/**
 * Migration ajoutant la colonne « en_cours » à la table des formations.
 */
final class AddEducationEnCoursColumn implements MigrationInterface
{
    /**
     * {@inheritDoc}
     */
    public function version(): string
    {
        return '20260601000010';
    }

    /**
     * {@inheritDoc}
     */
    public function description(): string
    {
        return 'Ajout du statut « en cours » à la table education';
    }

    /**
     * {@inheritDoc}
     */
    public function up(Connection $connection): void
    {
        // La valeur par défaut est appliquée automatiquement à toutes les
        // lignes existantes : aucune formation ne bascule en cours à tort.
        $connection->pdo()->exec(
            'ALTER TABLE education ADD COLUMN en_cours TINYINT NOT NULL DEFAULT 0'
        );

        $connection->pdo()->exec('CREATE INDEX idx_education_en_cours ON education (en_cours)');
    }
}
