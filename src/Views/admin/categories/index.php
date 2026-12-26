<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : index.php (vue Catégories)
 *  Rôle     : Arborescence des catégories et sous-catégories partagées.
 *  Couche   : Views / Admin / Categories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Category;
use App\Utils\Sanitizer;

/**
 * Arborescence d'un module.
 *
 * @var array<int, array{category: Category, children: array<int, Category>}> $competences
 * @var array<int, array{category: Category, children: array<int, Category>}> $loisirs
 */

$esc = static fn (?string $value): string => Sanitizer::escape($value);
?>
<section class="admin-section" aria-labelledby="categories-list">
    <div class="admin-toolbar">
        <h2 id="categories-list" class="admin-section__title">Catégories et sous-catégories</h2>
        <a class="button button--primary" href="/admin/categories/nouvelle">Nouvelle catégorie</a>
    </div>

    <p class="admin-hint">
        Le classement est partagé entre les compétences et les loisirs. Une sous-catégorie hérite du module
        de sa catégorie parente. La suppression est refusée lorsqu’une catégorie est encore utilisée.
    </p>

    <?php foreach ([
        ['titre' => 'Compétences', 'tree' => $competences],
        ['titre' => 'Loisirs', 'tree' => $loisirs],
    ] as $bloc): ?>
        <div class="admin-card">
            <h3 class="admin-card__title"><?= $esc($bloc['titre']) ?></h3>

            <?php if ($bloc['tree'] === []): ?>
                <p class="admin-empty">Aucune catégorie pour ce module.</p>
            <?php else: ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col">Catégorie</th>
                                <th scope="col">Sous-catégorie</th>
                                <th scope="col" class="admin-table__actions-col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bloc['tree'] as $node): ?>
                                <?php $root = $node['category']; ?>
                                <tr>
                                    <td data-label="Catégorie">
                                        <strong><?= $esc($root->getNom()) ?></strong>
                                        <span class="badge">Racine</span>
                                    </td>
                                    <td data-label="Sous-catégorie">—</td>
                                    <td data-label="Actions" class="admin-table__actions">
                                        <a class="button button--small" href="/admin/categories/<?= (int) $root->getId() ?>/modifier">Modifier</a>
                                        <a class="button button--small button--danger" href="/admin/categories/<?= (int) $root->getId() ?>/supprimer">Supprimer</a>
                                    </td>
                                </tr>
                                <?php foreach ($node['children'] as $child): ?>
                                    <tr>
                                        <td data-label="Catégorie" class="admin-table__child">
                                            <span class="admin-tree__branch" aria-hidden="true">↳</span>
                                            <?= $esc($root->getNom()) ?>
                                        </td>
                                        <td data-label="Sous-catégorie"><?= $esc($child->getNom()) ?></td>
                                        <td data-label="Actions" class="admin-table__actions">
                                            <a class="button button--small" href="/admin/categories/<?= (int) $child->getId() ?>/modifier">Modifier</a>
                                            <a class="button button--small button--danger" href="/admin/categories/<?= (int) $child->getId() ?>/supprimer">Supprimer</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</section>
