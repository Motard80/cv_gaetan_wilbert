<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : form.php (vue Catégorie)
 *  Rôle     : Formulaire d'ajout / de modification d'une catégorie.
 *  Couche   : Views / Admin / Categories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Category;
use App\Utils\Sanitizer;

/** @var Category|null $category */
/** @var array<string, string> $errors */
/** @var array<string, mixed> $values */
/** @var array<int, string> $types */
/** @var array<int, Category> $competences */
/** @var array<int, Category> $loisirs */
/** @var array<int, Category> $formations */
/** @var string $csrfToken */

$esc   = static fn (?string $value): string => Sanitizer::escape($value);
$error = static fn (string $field): string => isset($errors[$field]) ? ' field--invalid' : '';
$value = static fn (string $field): string => $esc((string) ($values[$field] ?? ''));

$action   = $category === null ? '/admin/categories' : '/admin/categories/' . (int) $category->getId();
$selected = (string) ($values['parent_id'] ?? '');

$labels = ['competence' => 'Compétences', 'loisir' => 'Loisirs', 'formation' => 'Formations'];

/** Catégories parentes potentielles, étiquetées par module. */
$parents = [];
foreach ($competences as $root) {
    $parents[] = ['type' => 'competence', 'category' => $root];
}
foreach ($loisirs as $root) {
    $parents[] = ['type' => 'loisir', 'category' => $root];
}
foreach ($formations as $root) {
    $parents[] = ['type' => 'formation', 'category' => $root];
}
?>
<section class="admin-section">
    <div class="admin-toolbar">
        <h2 class="admin-section__title"><?= $category === null ? 'Nouvelle catégorie' : 'Modifier la catégorie' ?></h2>
        <a class="button button--ghost" href="/admin/categories">Retour à la liste</a>
    </div>

    <?php if (isset($errors['_global'])): ?>
        <p class="admin-alert admin-alert--error" role="alert"><?= $esc($errors['_global']) ?></p>
    <?php endif; ?>

    <form class="admin-form" method="post" action="<?= $esc($action) ?>" novalidate>
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">

        <div class="form-grid">
            <div class="field<?= $error('nom') ?>">
                <label class="field__label" for="nom">Libellé <span class="required">*</span></label>
                <input class="field__input" type="text" id="nom" name="nom" required maxlength="100"
                       value="<?= $value('nom') ?>">
                <?php if (isset($errors['nom'])): ?><p class="field__error"><?= $esc($errors['nom']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('type') ?>">
                <label class="field__label" for="type">Module <span class="required">*</span></label>
                <select class="field__input" id="type" name="type" required
                        data-type-select data-child-target="parent_id">
                    <?php foreach ($types as $type): ?>
                        <option value="<?= $esc($type) ?>"
                            <?= (string) ($values['type'] ?? '') === $type ? 'selected' : '' ?>>
                            <?= $esc($labels[$type] ?? $type) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['type'])): ?><p class="field__error"><?= $esc($errors['type']) ?></p><?php endif; ?>
            </div>

            <div class="field field--full<?= $error('parent_id') ?>">
                <label class="field__label" for="parent_id">Catégorie parente <span class="field__optional">(laisser vide pour une catégorie racine)</span></label>
                <select class="field__input" id="parent_id" name="parent_id" data-child-select="parent_id">
                    <option value="">— Catégorie racine —</option>
                    <?php foreach ($parents as $parent): ?>
                        <option value="<?= (int) $parent['category']->getId() ?>"
                                data-type="<?= $esc($parent['type']) ?>"
                            <?= $selected === (string) $parent['category']->getId() ? 'selected' : '' ?>>
                            <?= $esc($labels[$parent['type']] ?? $parent['type']) ?> — <?= $esc($parent['category']->getNom()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['parent_id'])): ?><p class="field__error"><?= $esc($errors['parent_id']) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label class="field__label" for="icon">Icône</label>
                <input class="field__input" type="text" id="icon" name="icon" maxlength="8"
                       placeholder="Ex. 🎓" value="<?= $value('icon') ?>">
                <p class="field__hint">Emoji ou symbole court affiché à côté du libellé (8 caractères maximum).</p>
                <?php if (isset($errors['icon'])): ?><p class="field__error"><?= $esc($errors['icon']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('position') ?>">
                <label class="field__label" for="position">Ordre d'affichage <span class="field__optional">(facultatif)</span></label>
                <input class="field__input" type="number" id="position" name="position" min="0" step="1"
                       value="<?= $value('position') ?>">
                <p class="field__hint">Position dans la liste ; laissée vide, la catégorie est placée en fin de liste.</p>
                <?php if (isset($errors['position'])): ?><p class="field__error"><?= $esc($errors['position']) ?></p><?php endif; ?>
            </div>

            <div class="field field--full<?= $error('description') ?>">
                <label class="field__label" for="description">Description</label>
                <textarea class="field__input" id="description" name="description" rows="3"
                          maxlength="500"><?= $value('description') ?></textarea>
                <p class="field__hint">Description facultative affichée dans l'arborescence (500 caractères maximum).</p>
                <?php if (isset($errors['description'])): ?><p class="field__error"><?= $esc($errors['description']) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="admin-form__actions">
            <button class="button button--primary" type="submit">
                <?= $category === null ? 'Ajouter la catégorie' : 'Enregistrer les modifications' ?>
            </button>
            <a class="button button--ghost" href="/admin/categories">Annuler</a>
        </div>
    </form>
</section>
