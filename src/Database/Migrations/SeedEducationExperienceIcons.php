<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : SeedEducationExperienceIcons.php
 *  Rôle     : Attribution des icônes aux formations et expériences existantes.
 *  Couche   : Database / Migrations
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Les entrées déjà présentes en base reçoivent une icône représentative,
 *  choisie dans une même charte (emojis du parcours professionnel) afin de
 *  garantir une uniformité visuelle sur l'interface. Le rapprochement s'appuie
 *  sur un fragment de libellé non accentué : il reste robuste à la casse, aux
 *  accents et aux majuscules, et ne modifie que les lignes correspondantes.
 *
 *  Les entrées ajoutées ultérieurement depuis l'administration définissent leur
 *  propre icône ; les lignes non reconnues conservent une icône vide.
 */

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\Connection;
use App\Database\MigrationInterface;

/**
 * Migration associant une icône aux formations et expériences existantes.
 */
final class SeedEducationExperienceIcons implements MigrationInterface
{
    /**
     * Icônes attribuées aux formations (fragment de libellé => icône).
     *
     * @var array<string, string>
     */
    private const EDUCATION_ICONS = [
        'Concepteur'      => '💻',
        'Web mobile'      => '🌐',
        'Cybers'          => '🔐',
        'Premier secours' => '⛑️',
    ];

    /**
     * Icônes attribuées aux expériences professionnelles (fragment => icône).
     *
     * @var array<string, string>
     */
    private const EXPERIENCE_ICONS = [
        'Chef de projet'   => '📊',
        'logistique'       => '📦',
        'Auto entrepreneur' => '🚀',
        'territorial'      => '🚑',
        'trochimique'      => '⚠️',
        'incendie'         => '🧯',
        'Sapeur pompier'   => '🚒',
        'quipier'          => '🤝',
        'Brancardier'      => '🏥',
    ];

    /**
     * {@inheritDoc}
     */
    public function version(): string
    {
        return '20260601000015';
    }

    /**
     * {@inheritDoc}
     */
    public function description(): string
    {
        return 'Attribution des icônes aux formations et expériences existantes';
    }

    /**
     * {@inheritDoc}
     */
    public function up(Connection $connection): void
    {
        $pdo = $connection->pdo();

        $education = $pdo->prepare(
            'UPDATE education SET icon = :icon WHERE diplome LIKE :motif AND icon = \'\''
        );

        foreach (self::EDUCATION_ICONS as $motif => $icon) {
            $education->execute(['icon' => $icon, 'motif' => '%' . $motif . '%']);
        }

        $experiences = $pdo->prepare(
            'UPDATE experiences SET icon = :icon WHERE poste LIKE :motif AND icon = \'\''
        );

        foreach (self::EXPERIENCE_ICONS as $motif => $icon) {
            $experiences->execute(['icon' => $icon, 'motif' => '%' . $motif . '%']);
        }
    }
}
