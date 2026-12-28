<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : index.php (vue Catégories)
 *  Rôle     : Arborescence des catégories et sous-catégories partagées.
 *  Couche   : Views / Admin / Categories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le classement est présenté module par module (compétences, loisirs,
 *  formations). Les catégories racines peuvent être réordonnées directement ;
 *  l'ordre fin d'une sous-catégorie s'ajuste depuis son formulaire (« Ordre
 *  d'affichage »).
 */

declare(strict_types=1);

use App\Models\Category;
use App\Utils\Sanitizer;

/** @var array<int, array{category: Category, children: array<int, Category>}> $competences */
/** @var array<int, array{category: Category, children: array<int, Category>}> $loisirs */
/** @var array<int, array{category: Category, children: array<int, Category>}> $formations */
/** @var string $csrfToken */

$esc = static fn (?string $value): string => Sanitizer::escape($value);

$blocks = [
    ['titre' => 'Compétences', 'tree' => $competences],
    ['titre' => 'Loisirs', 'tree' => $loisirs],
    ['titre' => 'Formations', 'tree' => $formations],
];
?>
<section class="admin-section" aria-labelledby="categories-list">
    <div class="admin-toolbar">
        <h2 id="categories-list" class="admin-section__title">Catégories et sous-catégories</h2>
        <a class="button button--primary" href="/admin/categories/nouvelle">Nouvelle catégorie</a>
    </div>

    <p class="admin-hint">
        Le classement est partagé entre les compétences, les loisirs et les formations. Une sous-catégorie hérite du
        module de sa catégorie parente. L'ordre des catégories racines se règle avec les flèches ; celui des
        sous-catégories avec le champ « Ordre d'affichage » de leur formulaire. La suppression est refusée lorsqu'une
        catégorie est encore utilisée.
    </p>

    <?php foreach ($blocks as $bloc): ?>
        <div class="admin-card">
            <h3 class="admin-card__title"><?= $esc($bloc['titre']) ?></h3>

            <?php if ($bloc['tree'] === []): ?>
                <p class="admin-empty">Aucune catégorie pour ce module.</p>
            <?php else: ?>
                <?php $total = count($bloc['tree']); ?>
                <div class="admin-table-wrap" data-reorder-csrf="<?= $esc($csrfToken) ?>">
                    <table class="admin-table admin-table--reorder">
                        <thead>
                            <tr>
                                <th scope="col" class="admin-table__order-col">Ordre</th>
                                <th scope="col">Catégorie</th>
                                <th scope="col">Sous-catégories</th>
                                <th scope="col" class="admin-table__actions-col">Actions</th>
                            </tr>
                        </thead>
                        <tbody data-reorder-list>
                            <?php foreach ($bloc['tree'] as $index => $node): ?>
                                <?php $root = $node['category']; ?>
                                <tr>
                                    <td data-label="Ordre" class="admin-table__order">
                                        <div class="order-controls">
                                            <button type="button" class="order-btn" data-move="up"
                                                    data-url="/admin/categories/<?= (int) $root->getId() ?>/monter"
                                                    aria-label="Monter « <?= $esc($root->getNom()) ?> »"
                                                    title="Monter"<?= $index === 0 ? ' disabled' : '' ?>>&#9650;</button>
                                            <button type="button" class="order-btn" data-move="down"
                                                    data-url="/admin/categories/<?= (int) $root->getId() ?>/descendre"
                                                    aria-label="Descendre « <?= $esc($root->getNom()) ?> »"
                                                    title="Descendre"<?= $index === $total - 1 ? ' disabled' : '' ?>>&#9660;</button>
                                        </div>
                                    </td>
                                    <td data-label="Catégorie">
                                        <strong>
                                            <?php if ($root->getIcon() !== ''): ?>
                                                <span aria-hidden="true"><?= $esc($root->getIcon()) ?></span>
                                            <?php endif; ?>
                                            <?= $esc($root->getNom()) ?>
                                        </strong>
                                        <span class="badge">Racine</span>
                                        <?php if ($root->getDescription() !== ''): ?>
                                            <p class="admin-hint admin-hint--inline"><?= $esc($root->getDescription()) ?></p>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Sous-catégories">
                                        <?php if ($node['children'] === []): ?>
                                            —
                                        <?php else: ?>
                                            <ul class="admin-tree">
                                                <?php foreach ($node['children'] as $child): ?>
                                                    <li class="admin-tree__node">
                                                        <span class="admin-tree__branch" aria-hidden="true">↳</span>
                                                        <?php if ($child->getIcon() !== ''): ?>
                                                            <span aria-hidden="true"><?= $esc($child->getIcon()) ?></span>
                                                        <?php endif; ?>
                                                        <span class="admin-tree__label"><?= $esc($child->getNom()) ?></span>
                                                        <span class="admin-tree__actions">
                                                            <a class="button button--small" href="/admin/categories/<?= (int) $child->getId() ?>/modifier">Modifier</a>
                                                            <a class="button button--small button--danger" href="/admin/categories/<?= (int) $child->getId() ?>/supprimer">Supprimer</a>
                                                        </span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Actions" class="admin-table__actions">
                                        <a class="button button--small" href="/admin/categories/<?= (int) $root->getId() ?>/modifier">Modifier</a>
                                        <a class="button button--small button--danger" href="/admin/categories/<?= (int) $root->getId() ?>/supprimer">Supprimer</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</section>
