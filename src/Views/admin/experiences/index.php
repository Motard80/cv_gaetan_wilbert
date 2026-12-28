<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : index.php (vue Expériences)
 *  Rôle     : Liste, recherche, filtrage et tri des expériences pro.
 *  Couche   : Views / Admin / Experiences
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Experience;
use App\Utils\Sanitizer;

/** @var array<int, Experience> $experiences */
/** @var array<string, mixed> $filters */

$esc = static fn (?string $value): string => Sanitizer::escape($value);
$val = static fn (string $key): string => $esc((string) ($filters[$key] ?? ''));
?>
<section class="admin-section" aria-labelledby="experiences-list">
    <div class="admin-toolbar">
        <h2 id="experiences-list" class="admin-section__title">Expériences professionnelles</h2>
        <a class="button button--primary" href="/admin/experiences/nouvelle">Nouvelle expérience</a>
    </div>

    <form class="admin-filters" method="get" action="/admin/experiences" role="search">
        <div class="admin-filters__grid">
            <div class="field">
                <label class="field__label" for="f-q">Recherche</label>
                <input class="field__input" type="search" id="f-q" name="q" value="<?= $val('q') ?>"
                       placeholder="Poste, entreprise, lieu, missions…">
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
                    <option value="poste" <?= ($filters['sort'] ?? '') === 'poste' ? 'selected' : '' ?>>Poste</option>
                    <option value="entreprise" <?= ($filters['sort'] ?? '') === 'entreprise' ? 'selected' : '' ?>>Entreprise</option>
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
            <a class="button button--ghost" href="/admin/experiences">Réinitialiser</a>
        </div>
    </form>

    <?php if ($experiences === []): ?>
        <p class="admin-empty">Aucune expérience ne correspond à votre recherche.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Poste</th>
                        <th scope="col">Entreprise</th>
                        <th scope="col">Localisation</th>
                        <th scope="col">Période</th>
                        <th scope="col">Statut</th>
                        <th scope="col" class="admin-table__actions-col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($experiences as $experience): ?>
                        <tr>
                            <td data-label="Poste"><?= $experience->getIcon() !== '' ? $esc($experience->getIcon()) . ' ' : '' ?><strong><?= $esc($experience->getPoste()) ?></strong></td>
                            <td data-label="Entreprise"><?= $esc($experience->getEntreprise()) ?></td>
                            <td data-label="Localisation"><?= $esc($experience->getLocalisation()) ?></td>
                            <td data-label="Période"><?= $esc($experience->getPeriode()) ?></td>
                            <td data-label="Statut">
                                <?php if ($experience->isEnCours()): ?>
                                    <span class="badge badge--success">En cours</span>
                                <?php else: ?>
                                    <span class="badge">Terminée</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Actions" class="admin-table__actions">
                                <a class="button button--small" href="/admin/experiences/<?= (int) $experience->getId() ?>/modifier">Modifier</a>
                                <a class="button button--small button--danger" href="/admin/experiences/<?= (int) $experience->getId() ?>/supprimer">Supprimer</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
