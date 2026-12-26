<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : admin_flash.php
 *  Rôle     : Affichage des messages de retour (succès / erreur).
 *  Couche   : Views / Partials
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Les messages proviennent de la session (patron « flash ») : ils confirment
 *  le succès ou l'échec d'une opération et sont consommés une seule fois.
 */

declare(strict_types=1);

use App\Utils\Sanitizer;

/** @var string|null $flashSuccess Message de succès. */
/** @var string|null $flashError Message d'erreur. */
?>
<?php if (!empty($flashSuccess)): ?>
    <div class="admin-alert admin-alert--success" role="status">
        <span class="admin-alert__icon" aria-hidden="true">✔</span>
        <p class="admin-alert__text"><?= Sanitizer::escape((string) $flashSuccess) ?></p>
    </div>
<?php endif; ?>

<?php if (!empty($flashError)): ?>
    <div class="admin-alert admin-alert--error" role="alert">
        <span class="admin-alert__icon" aria-hidden="true">✖</span>
        <p class="admin-alert__text"><?= Sanitizer::escape((string) $flashError) ?></p>
    </div>
<?php endif; ?>
