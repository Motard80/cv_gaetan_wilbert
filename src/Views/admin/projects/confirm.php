<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : confirm.php (vue Projets)
 *  Rôle     : Confirmation explicite avant suppression définitive.
 *  Couche   : Views / Admin / Projects
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Project;
use App\Utils\Sanitizer;

/** @var Project $project */
/** @var string $csrfToken */

$esc = static fn (?string $value): string => Sanitizer::escape($value);
?>
<section class="admin-section admin-section--narrow">
    <h2 class="admin-section__title">Confirmer la suppression</h2>

    <div class="admin-alert admin-alert--warning" role="alert">
        <span class="admin-alert__icon" aria-hidden="true">⚠</span>
        <p class="admin-alert__text">
            Cette action est définitive. Le projet suivant sera supprimé et n’apparaîtra plus sur le site.
        </p>
    </div>

    <dl class="admin-recap">
        <div class="admin-recap__row">
            <dt>Nom</dt>
            <dd><?= $esc($project->getNom()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Description</dt>
            <dd><?= $esc($project->getDescription()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Technologies</dt>
            <dd><?= $esc(implode(', ', $project->getTechnologies())) ?></dd>
        </div>
    </dl>

    <p class="admin-recap__note">
        Éléments affectés : la fiche de ce projet seule. Aucune autre donnée n’est impactée.
    </p>

    <form class="admin-form__actions" method="post" action="/admin/projets/<?= (int) $project->getId() ?>/supprimer">
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
        <button class="button button--danger" type="submit">Oui, supprimer définitivement</button>
        <a class="button button--ghost" href="/admin/projets">Non, annuler</a>
    </form>
</section>
