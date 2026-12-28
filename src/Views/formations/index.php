<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : index.php (vue Formations)
 *  Rôle     : Page publique de navigation dans les formations par catégorie et
 *             sous-catégorie.
 *  Couche   : Views / Formations
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  La vue ne contient que de l'affichage : l'arborescence, la liste filtrée et
 *  les catégories de chaque formation sont préparées en amont par le service.
 */

declare(strict_types=1);

use App\Models\Category;
use App\Models\Education;
use App\Utils\Sanitizer;

/** @var array<int, Education> $formations */
/** @var array<int, array{category: Category, count: int, children: array<int, array{category: Category, count: int}>}> $navigation */
/** @var array<int, array<int, Category>> $categoriesByEducation */
/** @var string $query */
/** @var int $activeCategory */
/** @var int $total */

$esc = static fn (?string $value): string => Sanitizer::escape($value);

/** Libellé de la catégorie active (pour le titre des résultats). */
$activeLabel = null;
foreach ($navigation as $node) {
    if ((int) $node['category']->getId() === $activeCategory) {
        $activeLabel = $node['category']->getNom();
        break;
    }

    foreach ($node['children'] as $child) {
        if ((int) $child['category']->getId() === $activeCategory) {
            $activeLabel = $child['category']->getNom();
            break 2;
        }
    }
}
?>
<article class="formations">
    <header class="formations__header reveal">
        <h1 class="formations__title">Formations &amp; certifications</h1>
        <p class="formations__intro">
            Parcourez les formations par catégorie et sous-catégorie, ou utilisez la recherche pour
            retrouver un diplôme, un établissement ou une compétence particulière.
        </p>
    </header>

    <form class="formations__search reveal" method="get" action="/formations" role="search">
        <label class="formations__search-label" for="formations-q">Rechercher une formation</label>
        <div class="formations__search-row">
            <input class="formations__search-input" type="search" id="formations-q" name="q"
                   value="<?= $esc($query) ?>" placeholder="Diplôme, établissement, lieu, compétence…" autocomplete="off">
            <?php if ($activeCategory > 0): ?>
                <input type="hidden" name="categorie_id" value="<?= (int) $activeCategory ?>">
            <?php endif; ?>
            <button class="button button--primary" type="submit">Rechercher</button>
            <?php if ($query !== '' || $activeCategory > 0): ?>
                <a class="button button--ghost" href="/formations">Réinitialiser</a>
            <?php endif; ?>
        </div>
        <?php if ($activeCategory > 0 && $activeLabel !== null): ?>
            <p class="formations__search-scope">
                Filtre actif : <strong><?= $esc($activeLabel) ?></strong>
                <a href="/formations">Retirer le filtre</a>
            </p>
        <?php endif; ?>
    </form>

    <div class="formations__layout">
        <aside class="formations__nav reveal" aria-labelledby="formations-nav-title">
            <h2 id="formations-nav-title" class="formations__nav-title">Catégories</h2>

            <?php if ($navigation === []): ?>
                <p class="formations__empty">Aucune catégorie de formation n’est définie pour le moment.</p>
            <?php else: ?>
                <nav aria-label="Catégories de formations">
                    <ul class="category-tree">
                        <li class="category-tree__item">
                            <a class="category-tree__link<?= $activeCategory === 0 ? ' is-active' : '' ?>"
                               href="/formations"<?= $activeCategory === 0 ? ' aria-current="page"' : '' ?>>
                                <span class="category-tree__label">Toutes les formations</span>
                                <span class="category-tree__count"><?= (int) $total ?></span>
                            </a>
                        </li>

                        <?php foreach ($navigation as $node): ?>
                            <?php
                            $rootId      = (int) $node['category']->getId();
                            $rootActive  = $activeCategory === $rootId;
                            $childActive = false;

                            foreach ($node['children'] as $child) {
                                if ((int) $child['category']->getId() === $activeCategory) {
                                    $childActive = true;
                                    break;
                                }
                            }
                            ?>
                            <li class="category-tree__item">
                                <a class="category-tree__link<?= $rootActive ? ' is-active' : '' ?>"
                                   href="/formations?categorie_id=<?= $rootId ?>"
                                   <?= $rootActive ? 'aria-current="page"' : '' ?>>
                                    <?php if ($node['category']->getIcon() !== ''): ?>
                                        <span class="category-tree__icon" aria-hidden="true"><?= $esc($node['category']->getIcon()) ?></span>
                                    <?php endif; ?>
                                    <span class="category-tree__label"><?= $esc($node['category']->getNom()) ?></span>
                                    <span class="category-tree__count"><?= (int) $node['count'] ?></span>
                                </a>

                                <?php if ($node['children'] !== []): ?>
                                    <ul class="category-tree__children">
                                        <?php foreach ($node['children'] as $child): ?>
                                            <?php $childId = (int) $child['category']->getId(); ?>
                                            <li>
                                                <a class="category-tree__link category-tree__link--child<?= $activeCategory === $childId ? ' is-active' : '' ?>"
                                                   href="/formations?categorie_id=<?= $childId ?>"
                                                   <?= $activeCategory === $childId ? 'aria-current="page"' : '' ?>>
                                                    <?php if ($child['category']->getIcon() !== ''): ?>
                                                        <span class="category-tree__icon" aria-hidden="true"><?= $esc($child['category']->getIcon()) ?></span>
                                                    <?php endif; ?>
                                                    <span class="category-tree__label"><?= $esc($child['category']->getNom()) ?></span>
                                                    <span class="category-tree__count"><?= (int) $child['count'] ?></span>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </aside>

        <section class="formations__results" aria-labelledby="formations-results-title">
            <div class="formations__results-head">
                <h2 id="formations-results-title" class="formations__results-title">
                    <?= $activeLabel !== null ? $esc($activeLabel) : 'Toutes les formations' ?>
                </h2>
                <p class="formations__results-count">
                    <?= count($formations) ?> formation<?= count($formations) > 1 ? 's' : '' ?>
                </p>
            </div>

            <?php if ($formations === []): ?>
                <p class="formations__empty">Aucune formation ne correspond à votre recherche.</p>
            <?php else: ?>
                <ol class="formations__list">
                    <?php foreach ($formations as $item): ?>
                        <?php $itemId = (int) $item->getId(); ?>
                        <li class="formation-card reveal">
                            <h3 class="formation-card__title"><?= $esc($item->getDiplome()) ?></h3>

                            <p class="formation-card__meta">
                                <span class="formation-card__org"><?= $esc($item->getEtablissement()) ?></span>
                                <?php if (trim($item->getLocalisation()) !== ''): ?>
                                    <span class="formation-card__sep" aria-hidden="true">·</span>
                                    <span><?= $esc($item->getLocalisation()) ?></span>
                                <?php endif; ?>
                                <span class="formation-card__sep" aria-hidden="true">·</span>
                                <span class="formation-card__dates">
                                    <?= $esc($item->getDateDebut()) ?>
                                    —
                                    <?= $item->isEnCours() ? 'En cours' : $esc($item->getDateFin()) ?>
                                </span>
                                <?php if (isset(Education::NIVEAUX[$item->getNiveau()])): ?>
                                    <span class="formation-card__sep" aria-hidden="true">·</span>
                                    <span class="badge-status"><?= $esc($item->getNiveauLibelle()) ?></span>
                                <?php endif; ?>
                            </p>

                            <?php if ($item->getDescription() !== []): ?>
                                <ul class="bullets">
                                    <?php foreach ($item->getDescription() as $line): ?>
                                        <li><?= $esc((string) $line) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>

                            <?php $items = $categoriesByEducation[$itemId] ?? []; ?>
                            <?php if ($items !== []): ?>
                                <ul class="tags formation-card__categories" aria-label="Catégories">
                                    <?php foreach ($items as $category): ?>
                                        <li class="tag tag--link">
                                            <a href="/formations?categorie_id=<?= (int) $category->getId() ?>">
                                                <?php if ($category->getIcon() !== ''): ?>
                                                    <span aria-hidden="true"><?= $esc($category->getIcon()) ?></span>
                                                <?php endif; ?>
                                                <?= $esc($category->getNom()) ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </div>
</article>
