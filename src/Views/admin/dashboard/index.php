<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : index.php (vue Tableau de bord)
 *  Rôle     : Résumé des contenus existants et accès rapides aux modules.
 *  Couche   : Views / Admin / Dashboard
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Utils\Sanitizer;

/**
 * @var array{skills:int, experiences:int, hobbies:int, categories:int, education:int,
 *            projects:int, languages:int, rootCompetences:int, rootHobbies:int,
 *            subCategories:int} $summary
 */

$esc = static fn (?string $value): string => Sanitizer::escape($value);

/** @var array<int, array{label: string, value: int, hint: string, link: string}> $cards */
$cards = [
    [
        'label' => 'Compétences',
        'value' => (int) $summary['skills'],
        'hint'  => sprintf('%d catégorie(s) principale(s)', (int) $summary['rootCompetences']),
        'link'  => '/admin/competences',
    ],
    [
        'label' => 'Expériences professionnelles',
        'value' => (int) $summary['experiences'],
        'hint'  => 'Postes enregistrés',
        'link'  => '/admin/experiences',
    ],
    [
        'label' => 'Formation',
        'value' => (int) $summary['education'],
        'hint'  => 'Diplômes et cursus',
        'link'  => '/admin/formations',
    ],
    [
        'label' => 'Projets',
        'value' => (int) $summary['projects'],
        'hint'  => 'Réalisations présentées',
        'link'  => '/admin/projets',
    ],
    [
        'label' => 'Langues',
        'value' => (int) $summary['languages'],
        'hint'  => 'Langues et niveaux',
        'link'  => '/admin/langues',
    ],
    [
        'label' => 'Loisirs',
        'value' => (int) $summary['hobbies'],
        'hint'  => sprintf('%d catégorie(s) principale(s)', (int) $summary['rootHobbies']),
        'link'  => '/admin/loisirs',
    ],
    [
        'label' => 'Catégories & sous-catégories',
        'value' => (int) $summary['categories'],
        'hint'  => sprintf('%d sous-catégorie(s)', (int) $summary['subCategories']),
        'link'  => '/admin/categories',
    ],
];
?>
<section class="admin-section" aria-labelledby="admin-resume">
    <h2 id="admin-resume" class="admin-section__title">Résumé du contenu</h2>
    <p class="admin-section__intro">
        Vue d’ensemble des éléments publiés sur le site. Chaque carte donne accès au module de gestion correspondant.
    </p>

    <div class="admin-cards">
        <?php foreach ($cards as $card): ?>
            <a class="admin-card" href="<?= $esc($card['link']) ?>">
                <span class="admin-card__value"><?= (int) $card['value'] ?></span>
                <span class="admin-card__label"><?= $esc($card['label']) ?></span>
                <span class="admin-card__hint"><?= $esc($card['hint']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="admin-section" aria-labelledby="admin-actions">
    <h2 id="admin-actions" class="admin-section__title">Actions rapides</h2>
    <div class="admin-actions">
        <a class="button button--primary" href="/admin/competences/nouvelle">Ajouter une compétence</a>
        <a class="button button--primary" href="/admin/experiences/nouvelle">Ajouter une expérience</a>
        <a class="button button--primary" href="/admin/formations/nouvelle">Ajouter une formation</a>
        <a class="button button--primary" href="/admin/projets/nouveau">Ajouter un projet</a>
        <a class="button button--primary" href="/admin/langues/nouvelle">Ajouter une langue</a>
        <a class="button button--primary" href="/admin/loisirs/nouveau">Ajouter un loisir</a>
        <a class="button button--ghost" href="/admin/categories/nouvelle">Ajouter une catégorie</a>
        <a class="button button--ghost" href="/admin/identite">Modifier mes coordonnées</a>
    </div>
</section>
