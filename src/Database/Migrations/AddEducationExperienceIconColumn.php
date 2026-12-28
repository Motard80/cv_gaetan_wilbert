<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AddEducationExperienceIconColumn.php
 *  Rôle     : Ajout de l'icône d'affichage aux tables education et experiences.
 *  Couche   : Database / Migrations
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Chaque formation et chaque expérience professionnelle porte une icône courte
 *  (emoji ou symbole) qui la représente sur la frise chronologique du site
 *  public. La colonne suit exactement le modèle de la table « categories » :
 *  texte libre, valeur vide autorisée, aucun impact sur les données existantes.
 *  La valeur de repli est la chaîne vide : une entrée sans icône conserve la
 *  pastille par défaut de la frise.
 */

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\Connection;
use App\Database\MigrationInterface;

/**
 * Migration ajoutant la colonne « icon » aux formations et aux expériences.
 */
final class AddEducationExperienceIconColumn implements MigrationInterface
{
    /**
     * {@inheritDoc}
     */
    public function version(): string
    {
        return '20260601000014';
    }

    /**
     * {@inheritDoc}
     */
    public function description(): string
    {
        return 'Ajout de l\'icône aux tables education et experiences';
    }

    /**
     * {@inheritDoc}
     */
    public function up(Connection $connection): void
    {
        $pdo = $connection->pdo();

        // La valeur par défaut (chaîne vide) est appliquée automatiquement à
        // toutes les lignes existantes : aucune entrée ne se retrouve sans
        // valeur exploitable.
        $pdo->exec(
            'ALTER TABLE education ADD COLUMN icon VARCHAR(16) NOT NULL DEFAULT \'\''
        );

        $pdo->exec(
            'ALTER TABLE experiences ADD COLUMN icon VARCHAR(16) NOT NULL DEFAULT \'\''
        );
    }
}
