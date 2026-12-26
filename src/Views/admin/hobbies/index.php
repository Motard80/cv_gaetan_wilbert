<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : index.php (vue Loisirs)
 *  Rôle     : Liste, recherche, filtrage et tri des centres d'intérêt.
 *  Couche   : Views / Admin / Hobbies
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Category;
use App\Models\Hobby;
use App\Utils\Sanitizer;

/** @var array<int, Hobby> $hobbies */
/** @var array<string, mixed> $filters */
/** @var array<int, Category> $categories */
/** @var array<int, Category> $subCategories */

$esc = static fn (?string $value): string => Sanitizer::escape($value);
$val = static fn (string $key): string => $esc((string) ($filters[$key] ?? ''));

/** Sous-catégories indexées par catégorie parente (pour filtrage dynamique). */
$subByParent = [];
foreach ($subCategories as $sub) {
    if (!$sub->isRoot() && $sub->getParentId() !== null) {
        $subByParent[$sub->getParentId()][] = $sub;
    }
}
?>
<section class="admin-section" aria-labelledby="hobbies-list">
    <div class="admin-toolbar">
        <h2 id="hobbies-list" class="admin-section__title">Loisirs</h2>
        <a class="button button--primary" href="/admin/loisirs/nouveau">Nouveau loisir</a>
    </div>

    <form class="admin-filters" method="get" action="/admin/loisirs" role="search">
        <div class="admin-filters__grid">
            <div class="field">
                <label class="field__label" for="f-q">Recherche</label>
                <input class="field__input" type="search" id="f-q" name="q" value="<?= $val('q') ?>"
                       placeholder="Nom, description, catégorie…">
            </div>

            <div class="field">
                <label class="field__label" for="f-cat">Catégorie</label>
                <select class="field__input" id="f-cat" name="categorie_id" data-filter-parent="loisir">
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
                <select class="field__input" id="f-sub" name="sous_categorie_id" data-filter-child="loisir">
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
                <label class="field__label" for="f-sort">Trier par</label>
                <select class="field__input" id="f-sort" name="sort">
                    <option value="categorie" <?= ($filters['sort'] ?? '') === 'categorie' ? 'selected' : '' ?>>Catégorie</option>
                    <option value="nom" <?= ($filters['sort'] ?? '') === 'nom' ? 'selected' : '' ?>>Nom</option>
                </select>
            </div>

            <div class="field">
                <label class="field__label" for="f-dir">Ordre</label>
                <select class="field__input" id="f-dir" name="dir">
                    <option value="asc" <?= ($filters['dir'] ?? '') === 'asc' ? 'selected' : '' ?>>Croissant</option>
                    <option value="desc" <?= ($filters['dir'] ?? '') === 'desc' ? 'selected' : '' ?>>Décroissant</option>
                </select>
            </div>
        </div>

        <div class="admin-filters__actions">
            <button class="button button--primary" type="submit">Rechercher</button>
            <a class="button button--ghost" href="/admin/loisirs">Réinitialiser</a>
        </div>
    </form>

    <?php if ($hobbies === []): ?>
        <p class="admin-empty">Aucun loisir ne correspond à votre recherche.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Nom</th>
                        <th scope="col">Catégorie</th>
                        <th scope="col">Sous-catégorie</th>
                        <th scope="col">Description</th>
                        <th scope="col" class="admin-table__actions-col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($hobbies as $hobby): ?>
                        <tr>
                            <td data-label="Nom"><strong><?= $esc($hobby->getNom()) ?></strong></td>
                            <td data-label="Catégorie"><?= $esc($hobby->getCategorieNom()) ?></td>
                            <td data-label="Sous-catégorie"><?= $esc($hobby->getSousCategorieNom()) ?></td>
                            <td data-label="Description"><?= $esc($hobby->getDescription()) ?></td>
                            <td data-label="Actions" class="admin-table__actions">
                                <a class="button button--small" href="/admin/loisirs/<?= (int) $hobby->getId() ?>/modifier">Modifier</a>
                                <a class="button button--small button--danger" href="/admin/loisirs/<?= (int) $hobby->getId() ?>/supprimer">Supprimer</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
