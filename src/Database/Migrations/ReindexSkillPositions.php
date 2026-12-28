<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : ReindexSkillPositions.php
 *  Rôle     : Normalisation des positions des compétences.
 *  Couche   : Database / Migrations
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  La colonne « position » des compétences reprenait initialement le niveau de
 *  maîtrise (1 à 5) : elle comportait donc de nombreux doublons et ne pouvait
 *  pas garantir un ordre strict. Cette migration réindexe les positions de
 *  façon unique et continue (0, 1, 2, …) en conservant l'ordre existant
 *  (position croissante, puis identifiant croissant). Le réordonnancement de
 *  l'interface s'appuie ensuite sur des valeurs distinctes, ce qui rend un
 *  échange de positions (monter / descendre) fiable et sans ambiguïté.
 */

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\Connection;
use App\Database\MigrationInterface;

/**
 * Migration normalisant l'ordre (position) des compétences.
 */
final class ReindexSkillPositions implements MigrationInterface
{
    /**
     * {@inheritDoc}
     */
    public function version(): string
    {
        return '20260601000011';
    }

    /**
     * {@inheritDoc}
     */
    public function description(): string
    {
        return 'Normalisation des positions des compétences (ordre unique et continu)';
    }

    /**
     * {@inheritDoc}
     */
    public function up(Connection $connection): void
    {
        // Réindexation selon l'ordre actuel : les lignes sont lues dans l'ordre
        // (position, id) puis renumérotées de 0 à n-1. Aucune compétence n'est
        // perdue ni déplacée : seul l'écart entre positions devient unitaire.
        $rows = $connection->fetchAll('SELECT id FROM skills ORDER BY position ASC, id ASC');

        foreach ($rows as $index => $row) {
            $connection->execute(
                'UPDATE skills SET position = :position WHERE id = :id',
                ['position' => $index, 'id' => (int) $row['id']]
            );
        }
    }
}
