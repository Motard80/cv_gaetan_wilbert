<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : MigrationInterface.php
 *  Rôle     : Contrat commun à toutes les migrations de schéma.
 *  Couche   : Database
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Une migration décrit une évolution versionnée du schéma. Le migrateur
 *  n'applique que les migrations dont la version n'a pas encore été enregistrée,
 *  ce qui rend les mises à jour ultérieures automatiques et idempotentes.
 */

declare(strict_types=1);

namespace App\Database;

/**
 * Contrat implémenté par chaque migration.
 */
interface MigrationInterface
{
    /**
     * Retourne la version unique de la migration (ex. « 20260601000001 »).
     *
     * @return string
     */
    public function version(): string;

    /**
     * Retourne une description lisible de la migration.
     *
     * @return string
     */
    public function description(): string;

    /**
     * Applique la migration au schéma.
     *
     * @param Connection $connection Connexion à la base.
     *
     * @return void
     */
    public function up(Connection $connection): void;
}
