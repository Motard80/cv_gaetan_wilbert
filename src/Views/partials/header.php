<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : header.php
 *  Rôle     : En-tête de page : marque, navigation, bascule de thème et accès
 *             discret à l'espace d'administration (icône cadenas).
 *  Couche   : Views
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

/** @var string $currentPath Chemin courant (pour l'état actif de la navigation). */

use App\Utils\Sanitizer;

$currentPath = (string) ($currentPath ?? '/');

/**
 * Retourne l'attribut d'état actif pour un lien de navigation.
 *
 * @param string $path Chemin du lien.
 *
 * @return string Attribut HTML ou chaîne vide.
 */
$navState = static function (string $path) use ($currentPath): string {
    return $currentPath === $path ? ' aria-current="page" class="is-active"' : '';
};
?>
<header class="site-header">
    <div class="site-header__inner">
        <a class="brand" href="/" aria-label="Retour à l'accueil">
            <span class="brand__mark" aria-hidden="true">GW</span>
            <span class="brand__name">Gaëtan Wilbert</span>
        </a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-navigation"
                aria-label="Ouvrir le menu de navigation">
            <span class="nav-toggle__bars" aria-hidden="true"></span>
        </button>

        <nav id="primary-navigation" class="site-nav" aria-label="Navigation principale">
            <ul class="site-nav__list">
                <li><a href="/"<?= $navState('/') ?>>Accueil</a></li>
                <li><a href="/cv"<?= $navState('/cv') ?>>CV</a></li>
                <li><a href="/formations"<?= $navState('/formations') ?>>Formations</a></li>
                <li><a href="/cv/print"<?= $navState('/cv/print') ?>>Version imprimable</a></li>
                <li><a href="/contact"<?= $navState('/contact') ?>>Contact</a></li>
            </ul>
        </nav>

        <button class="theme-toggle" type="button" aria-label="Basculer entre le thème clair et sombre"
                aria-pressed="false">
            <span class="theme-toggle__icon" aria-hidden="true">◐</span>
        </button>

        <a class="admin-lock" href="/admin/login"
           aria-label="Accéder à l'espace d'administration" title="Espace d'administration">
            <svg class="admin-lock__icon" viewBox="0 0 24 24" width="16" height="16"
                 fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                 stroke-linejoin="round" aria-hidden="true" focusable="false">
                <rect x="4.5" y="10.5" width="15" height="10" rx="2.2"></rect>
                <path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"></path>
            </svg>
        </a>
    </div>
</header>
