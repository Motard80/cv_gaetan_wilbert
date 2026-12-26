<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : confirm.php (vue Expérience)
 *  Rôle     : Confirmation explicite avant suppression définitive.
 *  Couche   : Views / Admin / Experiences
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Experience;
use App\Utils\Sanitizer;

/** @var Experience $experience */
/** @var string $csrfToken */

$esc = static fn (?string $value): string => Sanitizer::escape($value);
?>
<section class="admin-section admin-section--narrow">
    <h2 class="admin-section__title">Confirmer la suppression</h2>

    <div class="admin-alert admin-alert--warning" role="alert">
        <span class="admin-alert__icon" aria-hidden="true">⚠</span>
        <p class="admin-alert__text">
            Cette action est définitive. L’expérience suivante sera supprimée et n’apparaîtra plus sur le site.
        </p>
    </div>

    <dl class="admin-recap">
        <div class="admin-recap__row">
            <dt>Poste</dt>
            <dd><?= $esc($experience->getPoste()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Entreprise</dt>
            <dd><?= $esc($experience->getEntreprise()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Localisation</dt>
            <dd><?= $esc($experience->getLocalisation()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Période</dt>
            <dd><?= $esc($experience->getPeriode()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Statut</dt>
            <dd><?= $experience->isEnCours() ? 'En cours' : 'Terminée' ?></dd>
        </div>
    </dl>

    <p class="admin-recap__note">
        Éléments affectés : la fiche de cette expérience seule. Aucune autre donnée n’est impactée.
    </p>

    <form class="admin-form__actions" method="post" action="/admin/experiences/<?= (int) $experience->getId() ?>/supprimer">
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
        <button class="button button--danger" type="submit">Oui, supprimer définitivement</button>
        <a class="button button--ghost" href="/admin/experiences">Non, annuler</a>
    </form>
</section>
