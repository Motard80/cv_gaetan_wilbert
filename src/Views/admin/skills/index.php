<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : index.php (vue Compétences)
 *  Rôle     : Liste, recherche, filtrage et tri des compétences.
 *  Couche   : Views / Admin / Skills
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Category;
use App\Models\Skill;
use App\Utils\Sanitizer;

/** @var array<int, Skill> $skills */
/** @var array<string, mixed> $filters */
/** @var array<int, Category> $categories */
/** @var array<int, Category> $subCategories */
/** @var array<int, string> $niveaux */
/** @var bool $reorderEnabled */
/** @var string $csrfToken */

$esc = static fn (?string $value): string => Sanitizer::escape($value);
$val = static fn (string $key): string => $esc((string) ($filters[$key] ?? ''));

/** Le réordonnancement n'est proposé que sur la liste complète, sans filtre. */
$reorderEnabled = (bool) ($reorderEnabled ?? false);

/** Valeurs par défaut du tri : position croissante (ordre d'affichage naturel). */
$sortValue = (string) ($filters['sort'] ?? 'position');
$dirValue  = (string) ($filters['dir'] ?? 'asc');

/** Sous-catégories indexées par catégorie parente (pour filtrage dynamique). */
$subByParent = [];
foreach ($subCategories as $sub) {
    if (!$sub->isRoot() && $sub->getParentId() !== null) {
        $subByParent[$sub->getParentId()][] = $sub;
    }
}
?>
<section class="admin-section" aria-labelledby="skills-list">
    <div class="admin-toolbar">
        <h2 id="skills-list" class="admin-section__title">Compétences</h2>
        <a class="button button--primary" href="/admin/competences/nouvelle">Nouvelle compétence</a>
    </div>

    <form class="admin-filters" method="get" action="/admin/competences" role="search">
        <div class="admin-filters__grid">
            <div class="field">
                <label class="field__label" for="f-q">Recherche</label>
                <input class="field__input" type="search" id="f-q" name="q" value="<?= $val('q') ?>"
                       placeholder="Nom, information, catégorie…">
            </div>

            <div class="field">
                <label class="field__label" for="f-cat">Catégorie</label>
                <select class="field__input" id="f-cat" name="categorie_id" data-filter-parent="competence">
                    <option value="">Toutes</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category->getId() ?>"
                            <?= (string) ($filters['categorie_id'] ?? '') === (string) $category->getId() ? 'selected' : '' ?>>
                            <?= $esc($category->getNom()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label class="field__label" for="f-sub">Sous-catégorie</label>
                <select class="field__input" id="f-sub" name="sous_categorie_id" data-filter-child="competence">
                    <option value="">Toutes</option>
                    <?php foreach ($subByParent as $parentId => $subs): ?>
                        <?php foreach ($subs as $sub): ?>
                            <option value="<?= (int) $sub->getId() ?>" data-parent="<?= (int) $parentId ?>"
                                <?= (string) ($filters['sous_categorie_id'] ?? '') === (string) $sub->getId() ? 'selected' : '' ?>>
                                <?= $esc($sub->getNom()) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label class="field__label" for="f-niveau">Niveau</label>
                <select class="field__input" id="f-niveau" name="niveau">
                    <option value="">Tous</option>
                    <?php foreach ($niveaux as $level => $label): ?>
                        <option value="<?= (int) $level ?>"
                            <?= (string) ($filters['niveau'] ?? '') === (string) $level ? 'selected' : '' ?>>
                            <?= (int) $level ?> — <?= $esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label class="field__label" for="f-sort">Trier par</label>
                <select class="field__input" id="f-sort" name="sort">
                    <option value="position" <?= $sortValue === 'position' ? 'selected' : '' ?>>Ordre d'affichage</option>
                    <option value="categorie" <?= $sortValue === 'categorie' ? 'selected' : '' ?>>Catégorie</option>
                    <option value="nom" <?= $sortValue === 'nom' ? 'selected' : '' ?>>Nom</option>
                    <option value="niveau" <?= $sortValue === 'niveau' ? 'selected' : '' ?>>Niveau</option>
                </select>
            </div>

            <div class="field">
                <label class="field__label" for="f-dir">Ordre</label>
                <select class="field__input" id="f-dir" name="dir">
                    <option value="asc" <?= $dirValue === 'asc' ? 'selected' : '' ?>>Croissant</option>
                    <option value="desc" <?= $dirValue === 'desc' ? 'selected' : '' ?>>Décroissant</option>
                </select>
            </div>
        </div>

        <div class="admin-filters__actions">
            <button class="button button--primary" type="submit">Rechercher</button>
            <a class="button button--ghost" href="/admin/competences">Réinitialiser</a>
        </div>
    </form>

    <?php if ($skills === []): ?>
        <p class="admin-empty">Aucune compétence ne correspond à votre recherche.</p>
    <?php else: ?>
        <?php $total = count($skills); ?>
        <div class="admin-table-wrap" data-reorder-csrf="<?= $esc($csrfToken) ?>">
            <table class="admin-table<?= $reorderEnabled ? ' admin-table--reorder' : '' ?>"
                <?= $reorderEnabled ? 'data-reorder-list' : '' ?>>
                <thead>
                    <tr>
                        <?php if ($reorderEnabled): ?>
                            <th scope="col" class="admin-table__order-col">Ordre</th>
                        <?php endif; ?>
                        <th scope="col">Nom</th>
                        <th scope="col">Catégorie</th>
                        <th scope="col">Sous-catégorie</th>
                        <th scope="col">Niveau</th>
                        <th scope="col">Informations</th>
                        <th scope="col" class="admin-table__actions-col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($skills as $index => $skill): ?>
                        <tr data-skill-id="<?= (int) $skill->getId() ?>">
                            <?php if ($reorderEnabled): ?>
                                <td data-label="Ordre" class="admin-table__order">
                                    <div class="order-controls">
                                        <button type="button" class="order-btn" data-move="up"
                                                data-url="/admin/competences/<?= (int) $skill->getId() ?>/monter"
                                                aria-label="Monter « <?= $esc($skill->getNom()) ?> »"
                                                title="Monter"<?= $index === 0 ? ' disabled' : '' ?>>&#9650;</button>
                                        <button type="button" class="order-btn" data-move="down"
                                                data-url="/admin/competences/<?= (int) $skill->getId() ?>/descendre"
                                                aria-label="Descendre « <?= $esc($skill->getNom()) ?> »"
                                                title="Descendre"<?= $index === $total - 1 ? ' disabled' : '' ?>>&#9660;</button>
                                    </div>
                                </td>
                            <?php endif; ?>
                            <td data-label="Nom"><strong><?= $esc($skill->getNom()) ?></strong></td>
                            <td data-label="Catégorie"><?= $esc($skill->getCategorieNom()) ?></td>
                            <td data-label="Sous-catégorie"><?= $esc($skill->getSousCategorieNom()) ?></td>
                            <td data-label="Niveau">
                                <span class="badge badge--level" data-level="<?= (int) $skill->getNiveau() ?>">
                                    <?= (int) $skill->getNiveau() ?>/5 — <?= $esc($skill->getNiveauLibelle()) ?>
                                </span>
                            </td>
                            <td data-label="Informations"><?= $esc($skill->getInfo()) ?></td>
                            <td data-label="Actions" class="admin-table__actions">
                                <a class="button button--small" href="/admin/competences/<?= (int) $skill->getId() ?>/modifier">Modifier</a>
                                <a class="button button--small button--danger" href="/admin/competences/<?= (int) $skill->getId() ?>/supprimer">Supprimer</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
