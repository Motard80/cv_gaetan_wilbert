<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : router.php
 *  Rôle     : Routeur pour le serveur de développement intégré de PHP.
 *  Couche   : Public
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Utilisation :
 *    php -S 127.0.0.1:8000 -t public public/router.php
 *
 *  Les fichiers statiques existants (CSS, JS, images) sont servis directement ;
 *  toute autre requête est transmise au Front Controller index.php.
 */

declare(strict_types=1);

$path = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$file = __DIR__ . $path;

// Serve les fichiers réels (assets, etc.) sans passer par l'application.
if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
