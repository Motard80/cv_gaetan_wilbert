<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : confirm.php (vue Catégorie)
 *  Rôle     : Confirmation avant suppression, avec rappel des éléments affectés.
 *  Couche   : Views / Admin / Categories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Category;
use App\Utils\Sanitizer;

/** @var Category $category */
/** @var array<int, string> $blockers */
/** @var string $csrfToken */

$esc  = static fn (?string $value): string => Sanitizer::escape($value);
$used = $blockers !== [];

$typeLabels = ['competence' => 'Compétences', 'loisir' => 'Loisirs'];
?>
<section class="admin-section admin-section--narrow">
    <h2 class="admin-section__title">Confirmer la suppression</h2>

    <?php if ($used): ?>
        <div class="admin-alert admin-alert--error" role="alert">
            <span class="admin-alert__icon" aria-hidden="true">⛔</span>
            <p class="admin-alert__text">
                Suppression impossible : cette catégorie est encore utilisée. Détachez ou supprimez d’abord
                les éléments suivants, puis réessayez.
            </p>
        </div>

        <ul class="admin-blockers">
            <?php foreach ($blockers as $blocker): ?>
                <li><?= $esc($blocker) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <div class="admin-alert admin-alert--warning" role="alert">
            <span class="admin-alert__icon" aria-hidden="true">⚠</span>
            <p class="admin-alert__text">
                Cette action est définitive. La catégorie suivante sera supprimée.
            </p>
        </div>
    <?php endif; ?>

    <dl class="admin-recap">
        <div class="admin-recap__row">
            <dt>Libellé</dt>
            <dd><?= $esc($category->getNom()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Module</dt>
            <dd><?= $esc($typeLabels[$category->getType()] ?? $category->getType()) ?></dd>
        </div>
        <div class="admin-recap__row">
            <dt>Niveau</dt>
            <dd><?= $category->isRoot() ? 'Catégorie racine' : 'Sous-catégorie' ?></dd>
        </div>
    </dl>

    <p class="admin-recap__note">
        <?php if ($used): ?>
            Éléments affectés : la suppression est bloquée tant que les éléments ci-dessus existent.
        <?php else: ?>
            Éléments affectés : cette catégorie seule. Aucune compétence ni loisir n’y est rattaché.
        <?php endif; ?>
    </p>

    <form class="admin-form__actions" method="post" action="/admin/categories/<?= (int) $category->getId() ?>/supprimer">
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">
        <?php if ($used): ?>
            <a class="button button--primary" href="/admin/categories">Retour à la liste</a>
        <?php else: ?>
            <button class="button button--danger" type="submit">Oui, supprimer définitivement</button>
            <a class="button button--ghost" href="/admin/categories">Non, annuler</a>
        <?php endif; ?>
    </form>
</section>
