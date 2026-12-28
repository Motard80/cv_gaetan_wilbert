<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : confirm.php (vue Langues)
 *  Rôle     : Confirmation explicite avant suppression définitive.
 *  Couche   : Views / Admin / Languages
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Language;
use App\Utils\Sanitizer;

/** @var Language $language */
/** @var string $csrfToken */

$esc = static fn (?string $value): string => Sanitizer::escape($value);
?>
<section class="admin-section admin-section--narrow">
    <h2 class="admin-section__title">Confirmer la suppression</h2>

    <div class="admin-alert admin-alert--warning" role="alert">
        <span class="admin-alert__icon" aria-hidden="true">⚠</span>
        <p class="admin-alert__text">
            Cette action est définitive. La langue suivante sera supprimée et n’apparaîtra plus sur le site.
        </p>
    </div>

    <dl class="admin-recap">
        <div class="admin-recap__row">
            <dt>Langue</dt>
            <dd><?= $esc($language->getNom()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Niveau</dt>
            <dd><?= $esc($language->getNiveau()) ?></dd>
        </div>
    </dl>

    <p class="admin-recap__note">
        Éléments affectés : la fiche de cette langue seule. Aucune autre donnée n’est impactée.
    </p>

    <form class="admin-form__actions" method="post" action="/admin/langues/<?= (int) $language->getId() ?>/supprimer">
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
        <button class="button button--danger" type="submit">Oui, supprimer définitivement</button>
        <a class="button button--ghost" href="/admin/langues">Non, annuler</a>
    </form>
</section>
