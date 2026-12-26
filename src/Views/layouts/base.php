<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : base.php
 *  Rôle     : Layout principal : structure HTML commune à toutes les pages.
 *  Couche   : Views
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  La vue de contenu est injectée dans $content par le moteur de rendu.
 */

declare(strict_types=1);

/** @var string $content Contenu HTML de la vue courante. */
/** @var string $title Titre de la page. */
/** @var string $description Description méta de la page. */
/** @var string $appName Nom de l'application. */

use App\Utils\Sanitizer;

$pageTitle = trim((string) ($title ?? '')) !== ''
    ? $title . ' — ' . $appName
    : $appName;
?>
<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Sanitizer::escape($pageTitle) ?></title>
    <meta name="description" content="<?= Sanitizer::escape((string) ($description ?? '')) ?>">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/print.css" media="print">
    <script src="/assets/js/app.js"></script>
</head>
<body class="<?= Sanitizer::escape((string) ($bodyClass ?? '')) ?>">
    <a class="skip-link" href="#contenu">Aller au contenu principal</a>
    <?php require __DIR__ . '/../partials/header.php'; ?>

    <main id="contenu" class="page">
        <?= $content ?>
    </main>

    <?php require __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
