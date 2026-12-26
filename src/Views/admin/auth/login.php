<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : login.php (vue Connexion)
 *  Rôle     : Formulaire d'authentification à l'administration.
 *  Couche   : Views / Admin
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Utils\Sanitizer;

/** @var string $csrfToken Jeton CSRF. */
/** @var array<string, string> $errors Erreurs de validation. */
/** @var string $email Adresse précédemment saisie. */

$esc = static fn (?string $value): string => Sanitizer::escape($value);
?>
<h2 class="admin-auth__heading">Connexion</h2>
<p class="admin-auth__intro">Accès réservé à l’administration du site.</p>

<?php if (isset($errors['credentials'])): ?>
    <p class="field__error" role="alert"><?= $esc($errors['credentials']) ?></p>
<?php endif; ?>

<form class="admin-form" method="post" action="/admin/login" novalidate>
    <input type="hidden" name="_csrf" value="<?= $esc($csrfToken) ?>">

    <div class="field">
        <label class="field__label" for="email">Adresse e-mail</label>
        <input class="field__input" type="email" id="email" name="email" required autocomplete="username"
               value="<?= $esc($email) ?>">
    </div>

    <div class="field">
        <label class="field__label" for="password">Mot de passe</label>
        <input class="field__input" type="password" id="password" name="password" required autocomplete="current-password">
    </div>

    <button class="button button--primary button--block" type="submit">Se connecter</button>
</form>
