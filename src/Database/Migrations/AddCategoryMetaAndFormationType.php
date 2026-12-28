<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AddCategoryMetaAndFormationType.php
 *  Rôle     : Ajout des métadonnées de catégorie (description, icône) et
 *             ouverture du classement au module « formation ».
 *  Couche   : Database / Migrations
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  La table « categories » était réservée aux compétences et aux loisirs. Le
 *  classement des formations réutilise la même hiérarchie : la contrainte CHECK
 *  est donc recréée pour admettre le type « formation ». Deux colonnes sont
 *  ajoutées pour enrichir l'affichage : une description facultative et une
 *  icône courte (emoji ou symbole), toutes deux optionnelles afin de ne pas
 *  impacter les données existantes.
 */

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\Connection;
use App\Database\MigrationInterface;

/**
 * Migration ajoutant les métadonnées de catégorie et le type « formation ».
 */
final class AddCategoryMetaAndFormationType implements MigrationInterface
{
    /**
     * {@inheritDoc}
     */
    public function version(): string
    {
        return '20260601000012';
    }

    /**
     * {@inheritDoc}
     */
    public function description(): string
    {
        return 'Catégories : description, icône et ouverture au module formation';
    }

    /**
     * {@inheritDoc}
     */
    public function up(Connection $connection): void
    {
        $pdo = $connection->pdo();

        // Métadonnées d'affichage : libellé court (icône) et description
        // facultative. Une icône vide reste autorisée : aucun libellé existant
        // n'est contraint.
        $pdo->exec(
            'ALTER TABLE categories
                ADD COLUMN description TEXT        NULL AFTER type,
                ADD COLUMN icon        VARCHAR(16) NOT NULL DEFAULT \'\' AFTER description'
        );

        // La contrainte d'origine n'autorisait que « competence » et « loisir ».
        // Elle est remplacée par une version admettant également « formation ».
        $pdo->exec('ALTER TABLE categories DROP CHECK chk_categories_type');
        $pdo->exec(
            'ALTER TABLE categories
                ADD CONSTRAINT chk_categories_type
                CHECK (type IN (\'competence\', \'loisir\', \'formation\'))'
        );
    }
}
