<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : confirm.php (vue Loisir)
 *  Rôle     : Confirmation explicite avant suppression définitive.
 *  Couche   : Views / Admin / Hobbies
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Hobby;
use App\Utils\Sanitizer;

/** @var Hobby $hobby */
/** @var string $csrfToken */

$esc = static fn (?string $value): string => Sanitizer::escape($value);
?>
<section class="admin-section admin-section--narrow">
    <h2 class="admin-section__title">Confirmer la suppression</h2>

    <div class="admin-alert admin-alert--warning" role="alert">
        <span class="admin-alert__icon" aria-hidden="true">⚠</span>
        <p class="admin-alert__text">
            Cette action est définitive. Le loisir suivant sera supprimé et n’apparaîtra plus sur le site.
        </p>
    </div>

    <dl class="admin-recap">
        <div class="admin-recap__row">
            <dt>Loisir</dt>
            <dd><?= $esc($hobby->getNom()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Catégorie</dt>
            <dd><?= $esc($hobby->getCategorieNom()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Sous-catégorie</dt>
            <dd><?= $esc($hobby->getSousCategorieNom()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Description</dt>
            <dd><?= $esc($hobby->getDescription()) ?></dd>
        </div>
    </dl>

    <p class="admin-recap__note">
        Éléments affectés : la fiche de ce loisir seule. Aucune autre donnée n’est impactée.
    </p>

    <form class="admin-form__actions" method="post" action="/admin/loisirs/<?= (int) $hobby->getId() ?>/supprimer">
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
        <button class="button button--danger" type="submit">Oui, supprimer définitivement</button>
        <a class="button button--ghost" href="/admin/loisirs">Non, annuler</a>
    </form>
</section>
