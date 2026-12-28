<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : form.php (vue Formation)
 *  Rôle     : Formulaire d'ajout / de modification d'une formation.
 *  Couche   : Views / Admin / Education
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Les dates sont libres (« 2015 », « 2016 — 2018 ») afin de rester tolérantes
 *  aux périodes non calendaires ; la description accepte une puce par ligne.
 *  La case « en cours » désactive automatiquement la date de fin (voir admin.js).
 */

declare(strict_types=1);

use App\Models\Education;
use App\Utils\Sanitizer;

/** @var Education|null $education */
/** @var array<string, string> $errors */
/** @var array<string, mixed> $values */
/** @var array<string, string> $niveaux */
/** @var string $csrfToken */

$esc   = static fn (?string $value): string => Sanitizer::escape($value);
$error = static fn (string $field): string => isset($errors[$field]) ? ' field--invalid' : '';
$value = static fn (string $field): string => $esc((string) ($values[$field] ?? ''));

$action  = $education === null ? '/admin/formations' : '/admin/formations/' . (int) $education->getId();
$enCours = (string) ($values['en_cours'] ?? '') !== '';
?>
<section class="admin-section">
    <div class="admin-toolbar">
        <h2 class="admin-section__title"><?= $education === null ? 'Nouvelle formation' : 'Modifier la formation' ?></h2>
        <a class="button button--ghost" href="/admin/formations">Retour à la liste</a>
    </div>

    <?php if (isset($errors['_global'])): ?>
        <p class="admin-alert admin-alert--error" role="alert"><?= $esc($errors['_global']) ?></p>
    <?php endif; ?>

    <form class="admin-form admin-form--wide" method="post" action="<?= $esc($action) ?>" novalidate>
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">

        <div class="form-grid">
            <div class="field<?= $error('diplome') ?>">
                <label class="field__label" for="diplome">Diplôme / intitulé <span class="required">*</span></label>
                <input class="field__input" type="text" id="diplome" name="diplome" required maxlength="150"
                       value="<?= $value('diplome') ?>">
                <?php if (isset($errors['diplome'])): ?><p class="field__error"><?= $esc($errors['diplome']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('etablissement') ?>">
                <label class="field__label" for="etablissement">Établissement <span class="required">*</span></label>
                <input class="field__input" type="text" id="etablissement" name="etablissement" required maxlength="150"
                       value="<?= $value('etablissement') ?>">
                <?php if (isset($errors['etablissement'])): ?><p class="field__error"><?= $esc($errors['etablissement']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('localisation') ?>">
                <label class="field__label" for="localisation">Localisation</label>
                <input class="field__input" type="text" id="localisation" name="localisation" maxlength="120"
                       value="<?= $value('localisation') ?>">
                <?php if (isset($errors['localisation'])): ?><p class="field__error"><?= $esc($errors['localisation']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('date_debut') ?>">
                <label class="field__label" for="date_debut">Date de début <span class="required">*</span></label>
                <input class="field__input" type="text" id="date_debut" name="date_debut" required maxlength="60"
                       placeholder="Ex. 2015" value="<?= $value('date_debut') ?>">
                <?php if (isset($errors['date_debut'])): ?><p class="field__error"><?= $esc($errors['date_debut']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('date_fin') ?>">
                <label class="field__label" for="date_fin">Date de fin <span class="field__optional">(sauf si en cours)</span></label>
                <input class="field__input" type="text" id="date_fin" name="date_fin" maxlength="60"
                       placeholder="Ex. 2018" value="<?= $value('date_fin') ?>" data-end-date>
                <?php if (isset($errors['date_fin'])): ?><p class="field__error"><?= $esc($errors['date_fin']) ?></p><?php endif; ?>
            </div>

            <div class="field field--check field--full">
                <label class="checkbox">
                    <input type="checkbox" id="en_cours" name="en_cours" value="1"
                           <?= $enCours ? 'checked' : '' ?> data-current-toggle="date_fin">
                    <span>Formation en cours (en cours de suivi)</span>
                </label>
                <p class="field__hint">Lorsque cette case est cochée, la date de fin est désactivée et n’est plus enregistrée ; la formation apparaît avec un statut « en cours ».</p>
            </div>

            <div class="field<?= $error('niveau') ?>">
                <label class="field__label" for="niveau">Niveau de formation <span class="required">*</span></label>
                <select class="field__input" id="niveau" name="niveau" required
                        data-required-select="Veuillez sélectionner un niveau de formation.">
                    <option value="">— Sélectionner un niveau —</option>
                    <?php foreach ($niveaux as $key => $label): ?>
                        <option value="<?= $esc((string) $key) ?>"
                            <?= (string) ($values['niveau'] ?? '') === (string) $key ? 'selected' : '' ?>>
                            <?= $esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="field__hint">Niveau de compétence ou de certification (cadre RNCP).</p>
                <?php if (isset($errors['niveau'])): ?><p class="field__error"><?= $esc($errors['niveau']) ?></p><?php endif; ?>
            </div>

            <div class="field field--full<?= $error('description') ?>">
                <label class="field__label" for="description">Détails de la formation</label>
                <textarea class="field__input" id="description" name="description" rows="6"
                          maxlength="5000"><?= $value('description') ?></textarea>
                <p class="field__hint">Une ligne par élément : chaque ligne est présentée comme une puce sur le site public.</p>
                <?php if (isset($errors['description'])): ?><p class="field__error"><?= $esc($errors['description']) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="admin-form__actions">
            <button class="button button--primary" type="submit">
                <?= $education === null ? 'Ajouter la formation' : 'Enregistrer les modifications' ?>
            </button>
            <a class="button button--ghost" href="/admin/formations">Annuler</a>
        </div>
    </form>
</section>
