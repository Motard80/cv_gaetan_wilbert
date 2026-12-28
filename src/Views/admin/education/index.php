<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : index.php (vue Formation)
 *  Rôle     : Liste, recherche et tri des formations.
 *  Couche   : Views / Admin / Education
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Education;
use App\Utils\Sanitizer;

/** @var array<int, Education> $formations */
/** @var array<string, mixed> $filters */
/** @var array<string, string> $niveaux */

$esc = static fn (?string $value): string => Sanitizer::escape($value);
$val = static fn (string $key): string => $esc((string) ($filters[$key] ?? ''));
$selectedNiveaux = array_map('strval', (array) ($filters['niveau'] ?? []));
?>
<section class="admin-section" aria-labelledby="formations-list">
    <div class="admin-toolbar">
        <h2 id="formations-list" class="admin-section__title">Formation</h2>
        <a class="button button--primary" href="/admin/formations/nouvelle">Nouvelle formation</a>
    </div>

    <form class="admin-filters" method="get" action="/admin/formations" role="search">
        <div class="admin-filters__grid">
            <div class="field">
                <label class="field__label" for="f-q">Recherche</label>
                <input class="field__input" type="search" id="f-q" name="q" value="<?= $val('q') ?>"
                       placeholder="Diplôme, établissement, lieu…">
            </div>

            <div class="field">
                <span class="field__label">Niveau</span>
                <div class="field__checks">
                    <?php foreach ($niveaux as $key => $label): ?>
                        <label class="checkbox">
                            <input type="checkbox" name="niveau[]" value="<?= $esc((string) $key) ?>"
                                <?= in_array((string) $key, $selectedNiveaux, true) ? 'checked' : '' ?>>
                            <span><?= $esc($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                    <label class="checkbox">
                        <input type="checkbox" name="niveau[]" value="<?= $esc(Education::NIVEAU_NON_RENSEIGNE) ?>"
                            <?= in_array(Education::NIVEAU_NON_RENSEIGNE, $selectedNiveaux, true) ? 'checked' : '' ?>>
                        <span><?= $esc(Education::NIVEAU_NON_RENSEIGNE_LIBELLE) ?></span>
                    </label>
                </div>
            </div>

            <div class="field">
                <label class="field__label" for="f-en-cours">Statut</label>
                <select class="field__input" id="f-en-cours" name="en_cours">
                    <option value="">Toutes</option>
                    <option value="1" <?= ($filters['en_cours'] ?? '') === '1' ? 'selected' : '' ?>>En cours</option>
                    <option value="0" <?= ($filters['en_cours'] ?? '') === '0' ? 'selected' : '' ?>>Terminées</option>
                </select>
            </div>

            <div class="field">
                <label class="field__label" for="f-sort">Trier par</label>
                <select class="field__input" id="f-sort" name="sort">
                    <option value="date_debut" <?= ($filters['sort'] ?? '') === 'date_debut' ? 'selected' : '' ?>>Date de début</option>
                    <option value="date_fin" <?= ($filters['sort'] ?? '') === 'date_fin' ? 'selected' : '' ?>>Date de fin</option>
                    <option value="diplome" <?= ($filters['sort'] ?? '') === 'diplome' ? 'selected' : '' ?>>Diplôme</option>
                    <option value="etablissement" <?= ($filters['sort'] ?? '') === 'etablissement' ? 'selected' : '' ?>>Établissement</option>
                </select>
            </div>

            <div class="field">
                <label class="field__label" for="f-dir">Ordre</label>
                <select class="field__input" id="f-dir" name="dir">
                    <option value="desc" <?= ($filters['dir'] ?? '') === 'desc' ? 'selected' : '' ?>>Décroissant</option>
                    <option value="asc" <?= ($filters['dir'] ?? '') === 'asc' ? 'selected' : '' ?>>Croissant</option>
                </select>
            </div>
        </div>

        <div class="admin-filters__actions">
            <button class="button button--primary" type="submit">Rechercher</button>
            <a class="button button--ghost" href="/admin/formations">Réinitialiser</a>
        </div>
    </form>

    <?php if ($formations === []): ?>
        <p class="admin-empty">Aucune formation ne correspond à votre recherche.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Diplôme</th>
                        <th scope="col">Établissement</th>
                        <th scope="col">Localisation</th>
                        <th scope="col">Niveau</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Période</th>
                        <th scope="col" class="admin-table__actions-col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($formations as $item): ?>
                        <tr>
                            <td data-label="Diplôme"><strong><?= $esc($item->getDiplome()) ?></strong></td>
                            <td data-label="Établissement"><?= $esc($item->getEtablissement()) ?></td>
                            <td data-label="Localisation"><?= $esc($item->getLocalisation()) ?></td>
                            <td data-label="Niveau"><span class="badge"><?= $esc($item->getNiveauLibelle()) ?></span></td>
                            <td data-label="Statut">
                                <?php if ($item->isEnCours()): ?>
                                    <div class="status">
                                        <span class="badge badge--success">En cours</span>
                                        <span class="status__hint"><?= $esc($item->getProgression()) ?></span>
                                    </div>
                                <?php else: ?>
                                    <span class="badge">Terminée</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Période"><?= $esc($item->getPeriode()) ?></td>
                            <td data-label="Actions" class="admin-table__actions">
                                <a class="button button--small" href="/admin/formations/<?= (int) $item->getId() ?>/modifier">Modifier</a>
                                <a class="button button--small button--danger" href="/admin/formations/<?= (int) $item->getId() ?>/supprimer">Supprimer</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
