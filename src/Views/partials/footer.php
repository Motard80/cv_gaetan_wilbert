<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : footer.php
 *  Rôle     : Pied de page commun.
 *  Couche   : Views
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);
?>
<footer class="site-footer">
    <div class="site-footer__inner">
        <p class="site-footer__copy">
            &copy; <?= date('Y') ?> Gaëtan Wilbert. Tous droits réservés.
        </p>
        <p class="site-footer__hint">
            Contenu géré depuis l’espace d’administration.
        </p>
    </div>
</footer>
