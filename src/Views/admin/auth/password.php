<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : password.php (vue Changement de mot de passe)
 *  Rôle     : Formulaire de changement de mot de passe (imposé au besoin).
 *  Couche   : Views / Admin
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Utils\Sanitizer;

/** @var string $csrfToken Jeton CSRF. */
/** @var array<string, string> $errors Erreurs de validation. */
/** @var bool $forced Changement imposé à la première connexion. */

$esc = static fn (?string $value): string => Sanitizer::escape($value);
?>
<h2 class="admin-auth__heading">Changer le mot de passe</h2>

<?php if (!empty($forced)): ?>
    <p class="admin-alert admin-alert--info" role="status">
        Pour des raisons de sécurité, vous devez définir un nouveau mot de passe avant de poursuivre.
    </p>
<?php endif; ?>

<form class="admin-form" method="post" action="/admin/password" novalidate>
    <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">

    <div class="field<?= isset($errors['current']) ? ' field--invalid' : '' ?>">
        <label class="field__label" for="current_password">Mot de passe actuel</label>
        <input class="field__input" type="password" id="current_password" name="current_password" required
               autocomplete="current-password">
        <?php if (isset($errors['current'])): ?><p class="field__error"><?= $esc($errors['current']) ?></p><?php endif; ?>
    </div>

    <div class="field<?= isset($errors['new']) ? ' field--invalid' : '' ?>">
        <label class="field__label" for="new_password">Nouveau mot de passe</label>
        <input class="field__input" type="password" id="new_password" name="new_password" required
               minlength="16" autocomplete="new-password">
        <p class="field__hint">Au moins 16 caractères, avec une minuscule, une majuscule, un chiffre et un caractère spécial.</p>
        <?php if (isset($errors['new'])): ?><p class="field__error"><?= $esc($errors['new']) ?></p><?php endif; ?>
    </div>

    <div class="field<?= isset($errors['confirme']) ? ' field--invalid' : '' ?>">
        <label class="field__label" for="confirm_password">Confirmer le nouveau mot de passe</label>
        <input class="field__input" type="password" id="confirm_password" name="confirm_password" required
               minlength="16" autocomplete="new-password">
        <?php if (isset($errors['confirme'])): ?><p class="field__error"><?= $esc($errors['confirme']) ?></p><?php endif; ?>
    </div>

    <button class="button button--primary button--block" type="submit">Enregistrer le nouveau mot de passe</button>
    <p class="admin-form__secondary"><a href="/admin">Retour au tableau de bord</a></p>
</form>
