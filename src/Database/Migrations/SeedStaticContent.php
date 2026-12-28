<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : SeedStaticContent.php
 *  Rôle     : Reprise en base du contenu auparavant défini dans data/cv.json.
 *  Couche   : Database / Migrations
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Cette migration transfère dans la base les seuls éléments factuels qui
 *  figuraient dans le fichier statique : les projets réellement déclarés et la
 *  langue (à compléter par le propriétaire). Aucune donnée n'est inventée : les
 *  emplacements marqués « [À COMPLÉTER] » sont conservés tels quels afin de ne
 *  rien perdre. Elle ne s'exécute qu'une seule fois.
 */

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\Connection;
use App\Database\MigrationInterface;

/**
 * Migration d'amorçage des projets et des langues.
 */
final class SeedStaticContent implements MigrationInterface
{
    /**
     * {@inheritDoc}
     */
    public function version(): string
    {
        return '20260601000008';
    }

    /**
     * {@inheritDoc}
     */
    public function description(): string
    {
        return 'Reprise des projets et des langues depuis data/cv.json';
    }

    /**
     * {@inheritDoc}
     */
    public function up(Connection $connection): void
    {
        // Projets réels déjà connus (nom, description, technologies, lien).
        /** @var array<int, array{nom: string, description: string, technologies: array<int, string>, lien: string}> $projects */
        $projects = [
            [
                'nom'          => 'Kelyalove',
                'description'  => 'Plateforme web développée en PHP 8 orienté objet (architecture MVC).',
                'technologies' => ['PHP 8 (POO, MVC)', 'MySQL', 'Stripe', 'Vue.js', 'Capacitor'],
                'lien'         => '[À COMPLÉTER]',
            ],
            [
                'nom'          => '2Boten1',
                'description'  => 'Bots Discord développés en Node.js.',
                'technologies' => ['Node.js', 'discord.js'],
                'lien'         => '[À COMPLÉTER]',
            ],
        ];

        $position = 0;

        foreach ($projects as $project) {
            $connection->execute(
                'INSERT INTO projects (nom, description, technologies, lien, position)
                 VALUES (:nom, :description, :technologies, :lien, :position)',
                [
                    'nom'          => $project['nom'],
                    'description'  => $project['description'],
                    'technologies' => implode("\n", $project['technologies']),
                    'lien'         => $project['lien'],
                    'position'     => $position,
                ]
            );

            $position++;
        }

        // Langue déclarée : intitulé et niveau restent à compléter par le propriétaire.
        $connection->execute(
            'INSERT INTO languages (nom, niveau, position) VALUES (:nom, :niveau, :position)',
            [
                'nom'      => '[À COMPLÉTER]',
                'niveau'   => '[À COMPLÉTER]',
                'position' => 0,
            ]
        );
    }
}
