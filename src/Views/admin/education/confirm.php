<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : confirm.php (vue Formation)
 *  Rôle     : Confirmation explicite avant suppression définitive.
 *  Couche   : Views / Admin / Education
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Education;
use App\Utils\Sanitizer;

/** @var Education $education */
/** @var string $csrfToken */

$esc = static fn (?string $value): string => Sanitizer::escape($value);
$periode = $education->getPeriode();
$statut  = $education->isEnCours() ? 'En cours' : 'Terminée';
?>
<section class="admin-section admin-section--narrow">
    <h2 class="admin-section__title">Confirmer la suppression</h2>

    <div class="admin-alert admin-alert--warning" role="alert">
        <span class="admin-alert__icon" aria-hidden="true">⚠</span>
        <p class="admin-alert__text">
            Cette action est définitive. La formation suivante sera supprimée et n’apparaîtra plus sur le site.
        </p>
    </div>

    <dl class="admin-recap">
        <div class="admin-recap__row">
            <dt>Diplôme</dt>
            <dd><?= $esc($education->getDiplome()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Établissement</dt>
            <dd><?= $esc($education->getEtablissement()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Localisation</dt>
            <dd><?= $esc($education->getLocalisation()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Niveau</dt>
            <dd><?= $esc($education->getNiveauLibelle()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Statut</dt>
            <dd><?= $esc($statut) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Période</dt>
            <dd><?= $esc($periode) ?></dd>
        </div>
    </dl>

    <p class="admin-recap__note">
        Éléments affectés : la fiche de cette formation seule. Aucune autre donnée n’est impactée.
    </p>

    <form class="admin-form__actions" method="post" action="/admin/formations/<?= (int) $education->getId() ?>/supprimer">
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
        <button class="button button--danger" type="submit">Oui, supprimer définitivement</button>
        <a class="button button--ghost" href="/admin/formations">Non, annuler</a>
    </form>
</section>
