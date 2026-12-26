<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : SeedContent.php
 *  Rôle     : Amorçage unique du contenu réel déjà connu du propriétaire.
 *  Couche   : Database / Migrations
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Cette migration transfère dans la base les seules informations factuelles
 *  existantes (catégories et intitulés de compétences, ainsi que les
 *  coordonnées réelles). Aucune donnée n'est inventée : le niveau de maîtrise
 *  est initialisé à une valeur neutre (3) que le propriétaire ajuste depuis
 *  l'interface d'administration. Elle ne s'exécute qu'une seule fois.
 */

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\Connection;
use App\Database\MigrationInterface;

/**
 * Migration d'amorçage du contenu.
 */
final class SeedContent implements MigrationInterface
{
    /**
     * {@inheritDoc}
     */
    public function version(): string
    {
        return '20260601000003';
    }

    /**
     * {@inheritDoc}
     */
    public function description(): string
    {
        return 'Amorçage des compétences réelles et des coordonnées';
    }

    /**
     * {@inheritDoc}
     */
    public function up(Connection $connection): void
    {
        // Catégories de compétences réellement déclarées par le propriétaire.
        /** @var array<string, array<int, string>> $categories */
        $categories = [
            'Langages & back-end' => ['PHP 8 (POO, MVC)', 'MySQL', 'Node.js'],
            'Front-end'           => ['JavaScript', 'Vue.js', 'HTML/CSS', 'Capacitor'],
            'Outils & services'   => ['Stripe', 'Git', 'Laragon', 'Plesk'],
        ];

        $categoryPosition = 0;

        foreach ($categories as $nom => $items) {
            $categoryId = $connection->insert(
                'INSERT INTO categories (nom, parent_id, type, position) VALUES (:nom, NULL, :type, :position)',
                ['nom' => $nom, 'type' => 'competence', 'position' => $categoryPosition]
            );

            $skillPosition = 0;

            foreach ($items as $intitule) {
                // Niveau neutre (3/5) : valeur de départ à ajuster par le propriétaire.
                $connection->execute(
                    'INSERT INTO skills (nom, niveau, info, categorie_id, sous_categorie_id, position)
                     VALUES (:nom, 3, NULL, :categorie_id, NULL, :position)',
                    [
                        'nom'          => $intitule,
                        'categorie_id' => $categoryId,
                        'position'     => $skillPosition,
                    ]
                );

                $skillPosition++;
            }

            $categoryPosition++;
        }

        // Coordonnées réelles déjà connues ; l'adresse et le résumé restent à
        // compléter par le propriétaire.
        $connection->execute(
            'UPDATE identity
                SET nom = :nom, email = :email, telephone = :telephone, updated_at = datetime(\'now\')
              WHERE id = 1',
            [
                'nom'       => 'Gaëtan Wilbert',
                'email'     => 'gaetan.wilbert@outlook.fr',
                'telephone' => '06 14 59 37 45',
            ]
        );
    }
}
