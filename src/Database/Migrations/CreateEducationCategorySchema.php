<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : CreateEducationCategorySchema.php
 *  Rôle     : Création de la table d'association formations ↔ catégories.
 *  Couche   : Database / Migrations
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Une formation peut être rattachée à plusieurs catégories et sous-catégories
 *  (relation plusieurs-à-plusieurs). La clé primaire composite (education_id,
 *  category_id) interdit d'enregistrer deux fois la même association : les
 *  doublons sont rejetés au niveau de la base.
 *
 *  Suppression :
 *    - la suppression d'une formation retire automatiquement ses associations
 *      (ON DELETE CASCADE sur education_id) ;
 *    - la suppression d'une catégorie encore associée est refusée au niveau de
 *      la base (ON DELETE RESTRICT), en cohérence avec les modules compétences
 *      et loisirs et avec le contrôle effectué par le service.
 */

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\Connection;
use App\Database\MigrationInterface;

/**
 * Migration créant la table pivot des associations formations ↔ catégories.
 */
final class CreateEducationCategorySchema implements MigrationInterface
{
    /**
     * {@inheritDoc}
     */
    public function version(): string
    {
        return '20260601000013';
    }

    /**
     * {@inheritDoc}
     */
    public function description(): string
    {
        return 'Création de la table d’association des formations aux catégories';
    }

    /**
     * {@inheritDoc}
     */
    public function up(Connection $connection): void
    {
        $connection->pdo()->exec(
            'CREATE TABLE education_category (
                education_id INT UNSIGNED NOT NULL,
                category_id  INT UNSIGNED NOT NULL,
                PRIMARY KEY (education_id, category_id),
                KEY idx_education_category_category (category_id),
                CONSTRAINT fk_education_category_education FOREIGN KEY (education_id)
                    REFERENCES education (id) ON DELETE CASCADE,
                CONSTRAINT fk_education_category_category FOREIGN KEY (category_id)
                    REFERENCES categories (id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }
}
