<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : form.php (vue Projets)
 *  Rôle     : Formulaire d'ajout / de modification d'un projet.
 *  Couche   : Views / Admin / Projects
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Les technologies sont saisies une par ligne : chaque ligne est présentée
 *  comme une étiquette distincte sur le site public.
 */

declare(strict_types=1);

use App\Models\Project;
use App\Utils\Sanitizer;

/** @var Project|null $project */
/** @var array<string, string> $errors */
/** @var array<string, mixed> $values */
/** @var string $csrfToken */

$esc   = static fn (?string $value): string => Sanitizer::escape($value);
$error = static fn (string $field): string => isset($errors[$field]) ? ' field--invalid' : '';
$value = static fn (string $field): string => $esc((string) ($values[$field] ?? ''));

$action = $project === null ? '/admin/projets' : '/admin/projets/' . (int) $project->getId();
?>
<section class="admin-section">
    <div class="admin-toolbar">
        <h2 class="admin-section__title"><?= $project === null ? 'Nouveau projet' : 'Modifier le projet' ?></h2>
        <a class="button button--ghost" href="/admin/projets">Retour à la liste</a>
    </div>

    <?php if (isset($errors['_global'])): ?>
        <p class="admin-alert admin-alert--error" role="alert"><?= $esc($errors['_global']) ?></p>
    <?php endif; ?>

    <form class="admin-form admin-form--wide" method="post" action="<?= $esc($action) ?>" novalidate>
        <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">

        <div class="form-grid">
            <div class="field<?= $error('nom') ?>">
                <label class="field__label" for="nom">Nom du projet <span class="required">*</span></label>
                <input class="field__input" type="text" id="nom" name="nom" required maxlength="150"
                       value="<?= $value('nom') ?>">
                <?php if (isset($errors['nom'])): ?><p class="field__error"><?= $esc($errors['nom']) ?></p><?php endif; ?>
            </div>

            <div class="field<?= $error('lien') ?>">
                <label class="field__label" for="lien">Lien</label>
                <input class="field__input" type="text" id="lien" name="lien" maxlength="255"
                       placeholder="https://…" value="<?= $value('lien') ?>">
                <?php if (isset($errors['lien'])): ?><p class="field__error"><?= $esc($errors['lien']) ?></p><?php endif; ?>
            </div>

            <div class="field field--full<?= $error('description') ?>">
                <label class="field__label" for="description">Description</label>
                <textarea class="field__input" id="description" name="description" rows="5"
                          maxlength="2000"><?= $value('description') ?></textarea>
                <?php if (isset($errors['description'])): ?><p class="field__error"><?= $esc($errors['description']) ?></p><?php endif; ?>
            </div>

            <div class="field field--full<?= $error('technologies') ?>">
                <label class="field__label" for="technologies">Technologies</label>
                <textarea class="field__input" id="technologies" name="technologies" rows="4"
                          maxlength="1000"><?= $value('technologies') ?></textarea>
                <p class="field__hint">Une technologie par ligne.</p>
                <?php if (isset($errors['technologies'])): ?><p class="field__error"><?= $esc($errors['technologies']) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="admin-form__actions">
            <button class="button button--primary" type="submit">
                <?= $project === null ? 'Ajouter le projet' : 'Enregistrer les modifications' ?>
            </button>
            <a class="button button--ghost" href="/admin/projets">Annuler</a>
        </div>
    </form>
</section>
