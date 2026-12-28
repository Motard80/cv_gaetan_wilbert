<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AddEducationNiveauColumn.php
 *  Rôle     : Ajout du niveau de formation à la table education.
 *  Couche   : Database / Migrations
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le niveau de formation est ajouté sous forme de texte : il stocke la clé
 *  d'une valeur prédéfinie (voir App\Models\Education::NIVEAUX). Les formations
 *  existantes, créées avant l'ajout du champ, reçoivent la valeur « non
 *  renseigné » afin de rester affichables et filtrables sans perte de données.
 *  Un index accélère le filtrage par niveau.
 */

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\Connection;
use App\Database\MigrationInterface;

/**
 * Migration ajoutant la colonne « niveau » à la table des formations.
 */
final class AddEducationNiveauColumn implements MigrationInterface
{
    /**
     * {@inheritDoc}
     */
    public function version(): string
    {
        return '20260601000009';
    }

    /**
     * {@inheritDoc}
     */
    public function description(): string
    {
        return 'Ajout du niveau de formation à la table education';
    }

    /**
     * {@inheritDoc}
     */
    public function up(Connection $connection): void
    {
        // La valeur par défaut est appliquée automatiquement à toutes les
        // lignes existantes : aucune formation ne se retrouve sans niveau.
        $connection->pdo()->exec(
            'ALTER TABLE education ADD COLUMN niveau VARCHAR(255) NOT NULL DEFAULT \'non_renseigne\''
        );

        $connection->pdo()->exec('CREATE INDEX idx_education_niveau ON education (niveau)');
    }
}
