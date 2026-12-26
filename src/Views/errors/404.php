<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : 404.php
 *  Rôle     : Page d'erreur 404 (ressource introuvable).
 *  Couche   : Views
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);
?>
<section class="error-page reveal">
    <p class="error-page__code">404</p>
    <h1 class="error-page__title">Page introuvable</h1>
    <p class="error-page__text">
        La page que vous recherchez n'existe pas ou a été déplacée.
    </p>
    <p class="error-page__actions">
        <a class="button button--primary" href="/">Retour à l'accueil</a>
        <a class="button button--ghost" href="/cv">Consulter le CV</a>
    </p>
</section>
