<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : bootstrap.php
 *  Rôle     : Amorçage commun aux tests (autoloader + base de test).
 *  Couche   : Tests
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

// Autoloader PSR-4 maison (aucune dépendance externe).
require dirname(__DIR__) . '/src/Core/Autoloader.php';

$autoloader = App\Core\Autoloader::create();
$autoloader->register();

// Micro-framework d'assertions.
require __DIR__ . '/TestCase.php';
