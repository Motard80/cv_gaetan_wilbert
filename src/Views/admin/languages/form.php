<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : form.php (vue Langues)
 *  Rôle     : Formulaire d'ajout / de modification d'une langue.
 *  Couche   : Views / Admin / Languages
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Language;
use App\Utils\Sanitizer;

/** @var Language|null $language */
/** @var array<string, string> $errors */
/** @var array<string, mixed> $values */
/** @var string $csrfToken */

$esc   = static fn (?string $value): string => Sanitizer::escape($value);
$error = static fn (string $field): string => isset($errors[$field]) ? ' field--invalid' : '';
$value = static fn (string $field): string => $esc((string) ($values[$field] ?? ''));

$action = $language === null ? '/admin/langues' : '/admin/langues/' . (int) $language->getId();
?>
<section class="admin-section">
    <div class="admin-toolbar">
        <h2 class="admin-section__title"><?= $language === null ? 'Nouvelle langue' : 'Modifier la langue' ?></h2>
        <a class="button button--ghost" href="/admin/langues">Retour à la liste</a>
    </div>

    <?php if (isset($errors['_global'])): ?>
        <p class="admin-alert admin-alert--error" role="alert"><?= $esc($errors['_global']) ?></p>
    <?php endif; ?>

    <form class="admin-form" method="post" action="<?= $esc($action) ?>" novalidate>
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">

        <div class="form-grid">
            <div class="field<?= $error('nom') ?>">
                <label class="field__label" for="nom">Langue <span class="required">*</span></label>
                <input class="field__input" type="text" id="nom" name="nom" required maxlength="100"
                       placeholder="Ex. Anglais" value="<?= $value('nom') ?>">
                <?php if (isset($errors['nom'])): ?><p class="field__error"><?= $esc($errors['nom']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('niveau') ?>">
                <label class="field__label" for="niveau">Niveau <span class="required">*</span></label>
                <input class="field__input" type="text" id="niveau" name="niveau" required maxlength="100"
                       placeholder="Ex. Courant (C1)" value="<?= $value('niveau') ?>">
                <?php if (isset($errors['niveau'])): ?><p class="field__error"><?= $esc($errors['niveau']) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="admin-form__actions">
            <button class="button button--primary" type="submit">
                <?= $language === null ? 'Ajouter la langue' : 'Enregistrer les modifications' ?>
            </button>
            <a class="button button--ghost" href="/admin/langues">Annuler</a>
        </div>
    </form>
</section>
