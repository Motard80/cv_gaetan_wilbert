<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : index.php (vue Langues)
 *  Rôle     : Liste, recherche et tri des langues.
 *  Couche   : Views / Admin / Languages
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Language;
use App\Utils\Sanitizer;

/** @var array<int, Language> $languages */
/** @var array<string, mixed> $filters */

$esc = static fn (?string $value): string => Sanitizer::escape($value);
$val = static fn (string $key): string => $esc((string) ($filters[$key] ?? ''));
?>
<section class="admin-section" aria-labelledby="languages-list">
    <div class="admin-toolbar">
        <h2 id="languages-list" class="admin-section__title">Langues</h2>
        <a class="button button--primary" href="/admin/langues/nouvelle">Nouvelle langue</a>
    </div>

    <form class="admin-filters" method="get" action="/admin/langues" role="search">
        <div class="admin-filters__grid">
            <div class="field">
                <label class="field__label" for="f-q">Recherche</label>
                <input class="field__input" type="search" id="f-q" name="q" value="<?= $val('q') ?>"
                       placeholder="Langue, niveau…">
            </div>

            <div class="field">
                <label class="field__label" for="f-sort">Trier par</label>
                <select class="field__input" id="f-sort" name="sort">
                    <option value="position" <?= ($filters['sort'] ?? '') === 'position' ? 'selected' : '' ?>>Position</option>
                    <option value="nom" <?= ($filters['sort'] ?? '') === 'nom' ? 'selected' : '' ?>>Nom</option>
                    <option value="niveau" <?= ($filters['sort'] ?? '') === 'niveau' ? 'selected' : '' ?>>Niveau</option>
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
            <a class="button button--ghost" href="/admin/langues">Réinitialiser</a>
        </div>
    </form>

    <?php if ($languages === []): ?>
        <p class="admin-empty">Aucune langue ne correspond à votre recherche.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Langue</th>
                        <th scope="col">Niveau</th>
                        <th scope="col" class="admin-table__actions-col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($languages as $item): ?>
                        <tr>
                            <td data-label="Langue"><strong><?= $esc($item->getNom()) ?></strong></td>
                            <td data-label="Niveau"><?= $esc($item->getNiveau()) ?></td>
                            <td data-label="Actions" class="admin-table__actions">
                                <a class="button button--small" href="/admin/langues/<?= (int) $item->getId() ?>/modifier">Modifier</a>
                                <a class="button button--small button--danger" href="/admin/langues/<?= (int) $item->getId() ?>/supprimer">Supprimer</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
