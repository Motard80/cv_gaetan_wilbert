<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : form.php (vue Expérience)
 *  Rôle     : Formulaire d'ajout / de modification d'une expérience.
 *  Couche   : Views / Admin / Experiences
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  La case à cocher « en cours » désactive automatiquement le champ de date de
 *  fin (voir admin.js). La cohérence est également garantie côté serveur.
 */

declare(strict_types=1);

use App\Models\Experience;
use App\Utils\Sanitizer;

/** @var Experience|null $experience */
/** @var array<string, string> $errors */
/** @var array<string, mixed> $values */
/** @var string $csrfToken */

$esc   = static fn (?string $value): string => Sanitizer::escape($value);
$error = static fn (string $field): string => isset($errors[$field]) ? ' field--invalid' : '';
$value = static fn (string $field): string => $esc((string) ($values[$field] ?? ''));

$action  = $experience === null ? '/admin/experiences' : '/admin/experiences/' . (int) $experience->getId();
$enCours = (string) ($values['en_cours'] ?? '') !== '';
?>
<section class="admin-section">
    <div class="admin-toolbar">
        <h2 class="admin-section__title"><?= $experience === null ? 'Nouvelle expérience' : 'Modifier l’expérience' ?></h2>
        <a class="button button--ghost" href="/admin/experiences">Retour à la liste</a>
    </div>

    <?php if (isset($errors['_global'])): ?>
        <p class="admin-alert admin-alert--error" role="alert"><?= $esc($errors['_global']) ?></p>
    <?php endif; ?>

    <form class="admin-form admin-form--wide" method="post" action="<?= $esc($action) ?>" novalidate>
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">

        <div class="form-grid">
            <div class="field<?= $error('poste') ?>">
                <label class="field__label" for="poste">Intitulé du poste <span class="required">*</span></label>
                <input class="field__input" type="text" id="poste" name="poste" required maxlength="120"
                       value="<?= $value('poste') ?>">
                <?php if (isset($errors['poste'])): ?><p class="field__error"><?= $esc($errors['poste']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('entreprise') ?>">
                <label class="field__label" for="entreprise">Entreprise <span class="required">*</span></label>
                <input class="field__input" type="text" id="entreprise" name="entreprise" required maxlength="120"
                       value="<?= $value('entreprise') ?>">
                <?php if (isset($errors['entreprise'])): ?><p class="field__error"><?= $esc($errors['entreprise']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('localisation') ?>">
                <label class="field__label" for="localisation">Localisation <span class="required">*</span></label>
                <input class="field__input" type="text" id="localisation" name="localisation" required maxlength="120"
                       value="<?= $value('localisation') ?>">
                <?php if (isset($errors['localisation'])): ?><p class="field__error"><?= $esc($errors['localisation']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('icon') ?>">
                <label class="field__label" for="icon">Icône</label>
                <input class="field__input" type="text" id="icon" name="icon" maxlength="8"
                       placeholder="Ex. 💼" value="<?= $value('icon') ?>">
                <p class="field__hint">Emoji ou symbole court (8 caractères) affiché sur la frise du site public.</p>
                <?php if (isset($errors['icon'])): ?><p class="field__error"><?= $esc($errors['icon']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('date_debut') ?>">
                <label class="field__label" for="date_debut">Date de début <span class="required">*</span></label>
                <input class="field__input" type="date" id="date_debut" name="date_debut" required
                       value="<?= $value('date_debut') ?>">
                <?php if (isset($errors['date_debut'])): ?><p class="field__error"><?= $esc($errors['date_debut']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('date_fin') ?>">
                <label class="field__label" for="date_fin">Date de fin <span class="field__optional">(sauf si en cours)</span></label>
                <input class="field__input" type="date" id="date_fin" name="date_fin"
                       value="<?= $value('date_fin') ?>" data-end-date>
                <?php if (isset($errors['date_fin'])): ?><p class="field__error"><?= $esc($errors['date_fin']) ?></p><?php endif; ?>
            </div>

            <div class="field field--check field--full">
                <label class="checkbox">
                    <input type="checkbox" id="en_cours" name="en_cours" value="1"
                           <?= $enCours ? 'checked' : '' ?> data-current-toggle="date_fin">
                    <span>Expérience en cours (poste actuel)</span>
                </label>
                <p class="field__hint">Lorsque cette case est cochée, la date de fin est désactivée et n’est plus enregistrée.</p>
            </div>

            <div class="field field--full<?= $error('description') ?>">
                <label class="field__label" for="description">Description détaillée des missions <span class="required">*</span></label>
                <textarea class="field__input" id="description" name="description" rows="8" required
                          maxlength="5000"><?= $value('description') ?></textarea>
                <p class="field__hint">Une mission par ligne : chaque ligne est présentée comme une puce sur le site public.</p>
                <?php if (isset($errors['description'])): ?><p class="field__error"><?= $esc($errors['description']) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="admin-form__actions">
            <button class="button button--primary" type="submit">
                <?= $experience === null ? 'Ajouter l’expérience' : 'Enregistrer les modifications' ?>
            </button>
            <a class="button button--ghost" href="/admin/experiences">Annuler</a>
        </div>
    </form>
</section>
