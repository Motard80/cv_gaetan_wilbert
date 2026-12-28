<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : index.php (vue Projets)
 *  Rôle     : Liste, recherche et tri des projets.
 *  Couche   : Views / Admin / Projects
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Project;
use App\Utils\Sanitizer;

/** @var array<int, Project> $projects */
/** @var array<string, mixed> $filters */

$esc = static fn (?string $value): string => Sanitizer::escape($value);
$val = static fn (string $key): string => $esc((string) ($filters[$key] ?? ''));
?>
<section class="admin-section" aria-labelledby="projects-list">
    <div class="admin-toolbar">
        <h2 id="projects-list" class="admin-section__title">Projets</h2>
        <a class="button button--primary" href="/admin/projets/nouveau">Nouveau projet</a>
    </div>

    <form class="admin-filters" method="get" action="/admin/projets" role="search">
        <div class="admin-filters__grid">
            <div class="field">
                <label class="field__label" for="f-q">Recherche</label>
                <input class="field__input" type="search" id="f-q" name="q" value="<?= $val('q') ?>"
                       placeholder="Nom, description, technologie…">
            </div>

            <div class="field">
                <label class="field__label" for="f-sort">Trier par</label>
                <select class="field__input" id="f-sort" name="sort">
                    <option value="position" <?= ($filters['sort'] ?? '') === 'position' ? 'selected' : '' ?>>Position</option>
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
            <a class="button button--ghost" href="/admin/projets">Réinitialiser</a>
        </div>
    </form>

    <?php if ($projects === []): ?>
        <p class="admin-empty">Aucun projet ne correspond à votre recherche.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Nom</th>
                        <th scope="col">Description</th>
                        <th scope="col">Technologies</th>
                        <th scope="col">Lien</th>
                        <th scope="col" class="admin-table__actions-col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $item): ?>
                        <tr>
                            <td data-label="Nom"><strong><?= $esc($item->getNom()) ?></strong></td>
                            <td data-label="Description"><?= $esc($item->getDescription()) ?></td>
                            <td data-label="Technologies"><?= $esc(implode(', ', $item->getTechnologies())) ?></td>
                            <td data-label="Lien">
                                <?php if ($item->hasLien()): ?>
                                    <a href="<?= $esc($item->getLien()) ?>" rel="noopener" target="_blank">Voir</a>
                                <?php else: ?>
                                    <span class="admin-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Actions" class="admin-table__actions">
                                <a class="button button--small" href="/admin/projets/<?= (int) $item->getId() ?>/modifier">Modifier</a>
                                <a class="button button--small button--danger" href="/admin/projets/<?= (int) $item->getId() ?>/supprimer">Supprimer</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
