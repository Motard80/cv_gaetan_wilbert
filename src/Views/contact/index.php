<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : index.php (vue Contact)
 *  Rôle     : Formulaire de contact accessible et sécurisé.
 *  Couche   : Views
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Utils\Sanitizer;

/** @var string $csrfToken Jeton anti-CSRF. */
/** @var array<string, string> $errors Erreurs de validation. */
/** @var array<string, string> $values Valeurs précédemment saisies. */
/** @var string|null $success Message de confirmation éventuel. */

$e = static fn (?string $value): string => Sanitizer::escape($value);
$value = static fn (string $key): string => Sanitizer::escape((string) ($values[$key] ?? ''));
?>
<section class="contact reveal">
    <header class="contact__header">
        <h1 class="contact__title">Me contacter</h1>
        <p class="contact__intro">
            Une question, une opportunité ou un projet ? Remplissez le formulaire ci-dessous.
        </p>
    </header>

    <?php if ($success !== null): ?>
        <p class="alert alert--success" role="status"><?= $e($success) ?></p>
    <?php endif; ?>

    <?php if (isset($errors['_global'])): ?>
        <p class="alert alert--error" role="alert"><?= $e($errors['_global']) ?></p>
    <?php endif; ?>

    <?php if (isset($errors['_csrf'])): ?>
        <p class="alert alert--error" role="alert"><?= $e($errors['_csrf']) ?></p>
    <?php endif; ?>

    <form class="form" method="post" action="/contact" novalidate>
        <input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">

        <div class="field<?= isset($errors['nom']) ? ' field--error' : '' ?>">
            <label for="nom">Nom <span class="field__required" aria-hidden="true">*</span></label>
            <input type="text" id="nom" name="nom" value="<?= $value('nom') ?>"
                   required autocomplete="name"
                   aria-required="true"
                   <?= isset($errors['nom']) ? 'aria-invalid="true" aria-describedby="nom-error"' : '' ?>>
            <?php if (isset($errors['nom'])): ?>
                <p class="field__error" id="nom-error"><?= $e($errors['nom']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field<?= isset($errors['email']) ? ' field--error' : '' ?>">
            <label for="email">Adresse e-mail <span class="field__required" aria-hidden="true">*</span></label>
            <input type="email" id="email" name="email" value="<?= $value('email') ?>"
                   required autocomplete="email"
                   aria-required="true"
                   <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>>
            <?php if (isset($errors['email'])): ?>
                <p class="field__error" id="email-error"><?= $e($errors['email']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field<?= isset($errors['sujet']) ? ' field--error' : '' ?>">
            <label for="sujet">Sujet <span class="field__required" aria-hidden="true">*</span></label>
            <input type="text" id="sujet" name="sujet" value="<?= $value('sujet') ?>"
                   required
                   aria-required="true"
                   <?= isset($errors['sujet']) ? 'aria-invalid="true" aria-describedby="sujet-error"' : '' ?>>
            <?php if (isset($errors['sujet'])): ?>
                <p class="field__error" id="sujet-error"><?= $e($errors['sujet']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field<?= isset($errors['message']) ? ' field--error' : '' ?>">
            <label for="message">Message <span class="field__required" aria-hidden="true">*</span></label>
            <textarea id="message" name="message" rows="7" required
                      aria-required="true"
                      <?= isset($errors['message']) ? 'aria-invalid="true" aria-describedby="message-error"' : '' ?>><?= $value('message') ?></textarea>
            <?php if (isset($errors['message'])): ?>
                <p class="field__error" id="message-error"><?= $e($errors['message']) ?></p>
            <?php endif; ?>
        </div>

        <?php /* Pot de miel anti-spam : masqué en CSS, un robot le remplira. */ ?>
        <div class="field field--honeypot" aria-hidden="true">
            <label for="site_web">Site web (laisser vide)</label>
            <input type="text" id="site_web" name="site_web" tabindex="-1" autocomplete="off">
        </div>

        <p class="form__note">Les champs marqués <span aria-hidden="true">*</span> sont obligatoires.</p>

        <button class="button button--primary" type="submit">Envoyer le message</button>
    </form>
</section>
