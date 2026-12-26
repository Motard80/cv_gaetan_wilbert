<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : header.php
 *  Rôle     : En-tête de page : marque, navigation et bascule de thème.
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
                <li><a href="/cv/print"<?= $navState('/cv/print') ?>>Version imprimable</a></li>
                <li><a href="/api/cv"<?= $navState('/api/cv') ?>>API JSON</a></li>
                <li><a href="/contact"<?= $navState('/contact') ?>>Contact</a></li>
            </ul>
        </nav>

        <button class="theme-toggle" type="button" aria-label="Basculer entre le thème clair et sombre"
                aria-pressed="false">
            <span class="theme-toggle__icon" aria-hidden="true">◐</span>
        </button>
    </div>
</header>
