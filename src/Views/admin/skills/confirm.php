<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : confirm.php (vue Compétence)
 *  Rôle     : Confirmation explicite avant suppression définitive.
 *  Couche   : Views / Admin / Skills
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Skill;
use App\Utils\Sanitizer;

/** @var Skill $skill */
/** @var string $csrfToken */

$esc = static fn (?string $value): string => Sanitizer::escape($value);
?>
<section class="admin-section admin-section--narrow">
    <h2 class="admin-section__title">Confirmer la suppression</h2>

    <div class="admin-alert admin-alert--warning" role="alert">
        <span class="admin-alert__icon" aria-hidden="true">⚠</span>
        <p class="admin-alert__text">
            Cette action est définitive. La compétence suivante sera supprimée et n’apparaîtra plus sur le site.
        </p>
    </div>

    <dl class="admin-recap">
        <div class="admin-recap__row">
            <dt>Compétence</dt>
            <dd><?= $esc($skill->getNom()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Catégorie</dt>
            <dd><?= $esc($skill->getCategorieNom()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Sous-catégorie</dt>
            <dd><?= $esc($skill->getSousCategorieNom()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Niveau</dt>
            <dd><?= (int) $skill->getNiveau() ?>/5 — <?= $esc($skill->getNiveauLibelle()) ?></dd>
        </div>
    </dl>

    <p class="admin-recap__note">
        Éléments affectés : la fiche de cette compétence seule. Aucune autre donnée n’est impactée.
    </p>

    <form class="admin-form__actions" method="post" action="/admin/competences/<?= (int) $skill->getId() ?>/supprimer">
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
        <button class="button button--danger" type="submit">Oui, supprimer définitivement</button>
        <a class="button button--ghost" href="/admin/competences">Non, annuler</a>
    </form>
</section>
