<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : edit.php (vue Identité)
 *  Rôle     : Édition des informations d'identité affichées sur le site.
 *  Couche   : Views / Admin / Identity
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Utils\Sanitizer;

/** @var array<string, string> $errors */
/** @var array<string, mixed> $values */
/** @var string $csrfToken */

$esc   = static fn (?string $value): string => Sanitizer::escape($value);
$error = static fn (string $field): string => isset($errors[$field]) ? ' field--invalid' : '';
$value = static fn (string $field): string => $esc((string) ($values[$field] ?? ''));
?>
<section class="admin-section">
    <div class="admin-toolbar">
        <h2 class="admin-section__title">Informations d’identité</h2>
        <a class="button button--ghost" href="/admin">Tableau de bord</a>
    </div>

    <p class="admin-hint">
        Ces informations sont affichées sur le site public. Les modifications sont immédiatement visibles.
    </p>

    <?php if (isset($errors['_global'])): ?>
        <p class="admin-alert admin-alert--error" role="alert"><?= $esc($errors['_global']) ?></p>
    <?php endif; ?>

    <form class="admin-form admin-form--wide" method="post" action="/admin/identite" novalidate>
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">

        <div class="form-grid">
            <div class="field<?= $error('nom') ?>">
                <label class="field__label" for="nom">Nom complet <span class="required">*</span></label>
                <input class="field__input" type="text" id="nom" name="nom" required maxlength="120"
                       value="<?= $value('nom') ?>">
                <?php if (isset($errors['nom'])): ?><p class="field__error"><?= $esc($errors['nom']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('titre') ?>">
                <label class="field__label" for="titre">Intitulé de poste <span class="required">*</span></label>
                <input class="field__input" type="text" id="titre" name="titre" required maxlength="120"
                       value="<?= $value('titre') ?>">
                <?php if (isset($errors['titre'])): ?><p class="field__error"><?= $esc($errors['titre']) ?></p><?php endif; ?>
            </div>

            <div class="field field--full<?= $error('adresse') ?>">
                <label class="field__label" for="adresse">Adresse postale <span class="required">*</span></label>
                <input class="field__input" type="text" id="adresse" name="adresse" required maxlength="200"
                       value="<?= $value('adresse') ?>" autocomplete="street-address">
                <?php if (isset($errors['adresse'])): ?><p class="field__error"><?= $esc($errors['adresse']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('telephone') ?>">
                <label class="field__label" for="telephone">Numéro de téléphone <span class="required">*</span></label>
                <input class="field__input" type="tel" id="telephone" name="telephone" required maxlength="30"
                       value="<?= $value('telephone') ?>" autocomplete="tel"
                       placeholder="+33 6 12 34 56 78">
                <?php if (isset($errors['telephone'])): ?><p class="field__error"><?= $esc($errors['telephone']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('email') ?>">
                <label class="field__label" for="email">Adresse e-mail <span class="required">*</span></label>
                <input class="field__input" type="email" id="email" name="email" required maxlength="180"
                       value="<?= $value('email') ?>" autocomplete="email">
                <?php if (isset($errors['email'])): ?><p class="field__error"><?= $esc($errors['email']) ?></p><?php endif; ?>
            </div>

            <div class="field field--full<?= $error('resume') ?>">
                <label class="field__label" for="resume">Résumé / accroche <span class="field__optional">(facultatif)</span></label>
                <textarea class="field__input" id="resume" name="resume" rows="5" maxlength="2000"><?= $value('resume') ?></textarea>
                <?php if (isset($errors['resume'])): ?><p class="field__error"><?= $esc($errors['resume']) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="admin-form__actions">
            <button class="button button--primary" type="submit">Enregistrer les modifications</button>
            <a class="button button--ghost" href="/admin">Annuler</a>
        </div>
    </form>
</section>
