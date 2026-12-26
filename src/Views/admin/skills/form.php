<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : form.php (vue Compétence)
 *  Rôle     : Formulaire d'ajout / de modification d'une compétence.
 *  Couche   : Views / Admin / Skills
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Category;
use App\Models\Skill;
use App\Utils\Sanitizer;

/** @var Skill|null $skill */
/** @var array<string, string> $errors */
/** @var array<string, mixed> $values */
/** @var array<int, Category> $categories */
/** @var array<int, Category> $subCategories */
/** @var array<int, string> $niveaux */
/** @var string $csrfToken */

$esc   = static fn (?string $value): string => Sanitizer::escape($value);
$error = static fn (string $field): string => isset($errors[$field]) ? ' field--invalid' : '';
$value = static fn (string $field): string => $esc((string) ($values[$field] ?? ''));

$action   = $skill === null ? '/admin/competences' : '/admin/competences/' . (int) $skill->getId();
$selected = (string) ($values['categorie_id'] ?? '');

/** Sous-catégories indexées par catégorie parente. */
$subByParent = [];
foreach ($subCategories as $sub) {
    if (!$sub->isRoot() && $sub->getParentId() !== null) {
        $subByParent[$sub->getParentId()][] = $sub;
    }
}
?>
<section class="admin-section">
    <div class="admin-toolbar">
        <h2 class="admin-section__title"><?= $skill === null ? 'Nouvelle compétence' : 'Modifier la compétence' ?></h2>
        <a class="button button--ghost" href="/admin/competences">Retour à la liste</a>
    </div>

    <?php if (isset($errors['_global'])): ?>
        <p class="admin-alert admin-alert--error" role="alert"><?= $esc($errors['_global']) ?></p>
    <?php endif; ?>

    <form class="admin-form admin-form--wide" method="post" action="<?= $esc($action) ?>" novalidate>
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">

        <div class="form-grid">
            <div class="field<?= $error('nom') ?>">
                <label class="field__label" for="nom">Nom de la compétence <span class="required">*</span></label>
                <input class="field__input" type="text" id="nom" name="nom" required maxlength="100"
                       value="<?= $value('nom') ?>">
                <?php if (isset($errors['nom'])): ?><p class="field__error"><?= $esc($errors['nom']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('niveau') ?>">
                <label class="field__label" for="niveau">Niveau de maîtrise <span class="required">*</span></label>
                <select class="field__input" id="niveau" name="niveau" required>
                    <?php foreach ($niveaux as $level => $label): ?>
                        <option value="<?= (int) $level ?>"
                            <?= (string) ($values['niveau'] ?? '') === (string) $level ? 'selected' : '' ?>>
                            <?= (int) $level ?> — <?= $esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['niveau'])): ?><p class="field__error"><?= $esc($errors['niveau']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('categorie_id') ?>">
                <label class="field__label" for="categorie_id">Catégorie <span class="required">*</span></label>
                <select class="field__input" id="categorie_id" name="categorie_id" required
                        data-category-select data-child-target="sous_categorie_id">
                    <option value="">— Sélectionner —</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category->getId() ?>"
                            <?= $selected === (string) $category->getId() ? 'selected' : '' ?>>
                            <?= $esc($category->getNom()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['categorie_id'])): ?><p class="field__error"><?= $esc($errors['categorie_id']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('sous_categorie_id') ?>">
                <label class="field__label" for="sous_categorie_id">Sous-catégorie <span class="field__optional">(facultative)</span></label>
                <select class="field__input" id="sous_categorie_id" name="sous_categorie_id"
                        data-child-select="sous_categorie_id">
                    <option value="">— Aucune —</option>
                    <?php foreach ($subByParent as $parentId => $subs): ?>
                        <?php foreach ($subs as $sub): ?>
                            <option value="<?= (int) $sub->getId() ?>" data-parent="<?= (int) $parentId ?>"
                                <?= (string) ($values['sous_categorie_id'] ?? '') === (string) $sub->getId() ? 'selected' : '' ?>>
                                <?= $esc($sub->getNom()) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['sous_categorie_id'])): ?><p class="field__error"><?= $esc($errors['sous_categorie_id']) ?></p><?php endif; ?>
            </div>

            <div class="field field--full<?= $error('info') ?>">
                <label class="field__label" for="info">Informations complémentaires <span class="field__optional">(facultatives)</span></label>
                <textarea class="field__input" id="info" name="info" rows="4" maxlength="500"><?= $value('info') ?></textarea>
                <?php if (isset($errors['info'])): ?><p class="field__error"><?= $esc($errors['info']) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="admin-form__actions">
            <button class="button button--primary" type="submit">
                <?= $skill === null ? 'Ajouter la compétence' : 'Enregistrer les modifications' ?>
            </button>
            <a class="button button--ghost" href="/admin/competences">Annuler</a>
        </div>
    </form>
</section>
