<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : admin.php
 *  Rôle     : Layout de l'interface d'administration.
 *  Couche   : Views / Layouts
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le layout s'adapte à deux situations :
 *    - administrateur connecté ($admin non nul) : barre latérale de navigation
 *      organisée par module + barre supérieure ;
 *    - visiteur non connecté (pages de connexion / mot de passe) : mise en page
 *      centrée, sans navigation.
 *
 *  Aucune logique métier ne figure ici : uniquement de l'affichage.
 */

declare(strict_types=1);

/** @var string $content Contenu HTML de la vue courante. */
/** @var string $title Titre de la page. */
/** @var string $appName Nom de l'application. */
/** @var string $currentPath Chemin courant. */
/** @var \App\Models\AdminUser|null $admin Administrateur connecté (null si non connecté). */
/** @var string|null $flashSuccess Message de succès éventuel. */
/** @var string|null $flashError Message d'erreur éventuel. */
/** @var string $csrfToken Jeton CSRF. */

use App\Utils\Sanitizer;

$currentPath  = (string) ($currentPath ?? '/admin');
$admin        = $admin ?? null;
$flashSuccess = $flashSuccess ?? null;
$flashError   = $flashError ?? null;
$csrfToken    = (string) ($csrfToken ?? '');
$pageTitle    = trim((string) ($title ?? '')) !== '' ? $title . ' — ' . $appName : $appName;

/**
 * Éléments de navigation de l'administration (chemin, libellé, icône).
 *
 * @var array<int, array{path: string, label: string, icon: string}>
 */
$navigation = [
    ['path' => '/admin', 'label' => 'Tableau de bord', 'icon' => '◎'],
    ['path' => '/admin/competences', 'label' => 'Compétences', 'icon' => '❖'],
    ['path' => '/admin/experiences', 'label' => 'Expériences', 'icon' => '◆'],
    ['path' => '/admin/formations', 'label' => 'Formation', 'icon' => '✎'],
    ['path' => '/admin/projets', 'label' => 'Projets', 'icon' => '⬢'],
    ['path' => '/admin/langues', 'label' => 'Langues', 'icon' => '⌘'],
    ['path' => '/admin/loisirs', 'label' => 'Loisirs', 'icon' => '♣'],
    ['path' => '/admin/categories', 'label' => 'Catégories', 'icon' => '⊞'],
    ['path' => '/admin/identite', 'label' => 'Identité', 'icon' => '✉'],
];

/**
 * Indique si un lien de navigation est actif pour le chemin courant.
 *
 * @param string $path Chemin du lien.
 *
 * @return string Attribut HTML ou chaîne vide.
 */
$isActive = static function (string $path) use ($currentPath): string {
    if ($path === '/admin') {
        return $currentPath === '/admin' ? ' is-active' : '';
    }

    return str_starts_with($currentPath, $path) ? ' is-active' : '';
};

/**
 * Jeton de version d'un fichier d'asset, fondé sur sa date de modification.
 * Il force le navigateur à recharger la ressource dès qu'elle change, sans
 * dépendre de la mise en cache du serveur.
 */
$assetVersion = static function (string $path): string {
    $file = dirname(__DIR__, 3) . '/public' . $path;
    $time = is_file($file) ? filemtime($file) : false;

    return $time !== false ? '?v=' . $time : '';
};
?>
<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= Sanitizer::escape((string) $pageTitle) ?></title>
    <link rel="stylesheet" href="/assets/css/style.css<?= $assetVersion('/assets/css/style.css') ?>">
    <link rel="stylesheet" href="/assets/css/admin.css<?= $assetVersion('/assets/css/admin.css') ?>">
    <script src="/assets/js/admin.js<?= $assetVersion('/assets/js/admin.js') ?>" defer></script>
</head>
<body class="admin-body<?= $admin === null ? ' admin-body--auth' : '' ?>">
    <a class="skip-link" href="#admin-contenu">Aller au contenu principal</a>

    <?php if ($admin !== null): ?>
        <div class="admin-shell">
            <aside class="admin-sidebar" id="admin-sidebar" aria-label="Navigation de l'administration">
                <div class="admin-sidebar__brand">
                    <span class="admin-sidebar__mark" aria-hidden="true">GW</span>
                    <span class="admin-sidebar__title">Administration</span>
                </div>

                <nav class="admin-nav">
                    <ul class="admin-nav__list">
                        <?php foreach ($navigation as $item): ?>
                            <li>
                                <a class="admin-nav__link<?= $isActive($item['path']) ?>" href="<?= Sanitizer::escape($item['path']) ?>">
                                    <span class="admin-nav__icon" aria-hidden="true"><?= Sanitizer::escape($item['icon']) ?></span>
                                    <span><?= Sanitizer::escape($item['label']) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>

                <div class="admin-sidebar__footer">
                    <a class="admin-nav__link<?= $isActive('/admin/password') ?>" href="/admin/password">
                        <span class="admin-nav__icon" aria-hidden="true">⚿</span>
                        <span>Mon mot de passe</span>
                    </a>
                    <form class="admin-logout" method="post" action="/admin/logout">
                        <input type="hidden" name="_csrf" value="<?= Sanitizer::escape($csrfToken) ?>">
                        <button class="admin-logout__button" type="submit">Se déconnecter</button>
                    </form>
                </div>
            </aside>

            <div class="admin-main">
                <header class="admin-topbar">
                    <button class="admin-burger" type="button" aria-expanded="false" aria-controls="admin-sidebar"
                            aria-label="Ouvrir le menu d'administration">
                        <span aria-hidden="true">☰</span>
                    </button>
                    <h1 class="admin-topbar__title"><?= Sanitizer::escape((string) ($title ?? '')) ?></h1>
                    <div class="admin-topbar__user">
                        <span class="admin-topbar__email"><?= Sanitizer::escape($admin->getEmail()) ?></span>
                        <a class="admin-topbar__site" href="/" target="_blank" rel="noopener noreferrer">Voir le site</a>
                    </div>
                </header>

                <main id="admin-contenu" class="admin-content">
                    <?php require __DIR__ . '/../partials/admin_flash.php'; ?>
                    <?= $content ?>
                </main>
            </div>
        </div>
    <?php else: ?>
        <main id="admin-contenu" class="admin-auth">
            <div class="admin-auth__card">
                <div class="admin-auth__brand">
                    <span class="admin-sidebar__mark" aria-hidden="true">GW</span>
                    <span>Administration</span>
                </div>
                <?php require __DIR__ . '/../partials/admin_flash.php'; ?>
                <?= $content ?>
            </div>
        </main>
    <?php endif; ?>
</body>
</html>
