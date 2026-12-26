<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : index.php
 *  Rôle     : Front Controller : unique point d'entrée de l'application.
 *  Couche   : Public
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Toutes les requêtes HTTP passent par ce fichier. Il enregistre l'autoloader
 *  puis délègue le traitement à App\Core\Application.
 */

declare(strict_types=1);

// Racine absolue du projet (dossier parent de public/).
define('BASE_PATH', dirname(__DIR__));

// Chargement de l'autoloader PSR-4 maison (aucune dépendance externe).
require BASE_PATH . '/src/Core/Autoloader.php';

$autoloader = App\Core\Autoloader::create();
$autoloader->register();

// Démarrage de l'application : configuration, routage, réponse.
(new App\Core\Application(BASE_PATH))->run();
