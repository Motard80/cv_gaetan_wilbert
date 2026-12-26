<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : app.php
 *  Rôle     : Configuration globale de l'application (environnement, debug,
 *             fuseau horaire, locale, chemins internes).
 *  Couche   : Configuration
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Ce fichier retourne un tableau associatif consommé par App\Utils\Config.
 *  Les chemins sont exprimés en relatif par rapport à la racine du projet ;
 *  App\Core\Application les résout en chemins absolus au démarrage.
 */

declare(strict_types=1);

return [
    // Nom affiché de l'application (utilisé par les vues et le layout).
    'name' => 'CV Gaëtan Wilbert',

    // Environnement courant : 'development' ou 'production'.
    'env' => 'development',

    // Mode debug : quand il vaut true, la trace complète des erreurs est
    // affichée. À passer à false en production pour ne jamais exposer
    // d'information technique aux visiteurs.
    'debug' => true,

    // Fuseau horaire appliqué à date_default_timezone_set().
    'timezone' => 'Europe/Paris',

    // Locale utilisée pour les fonctions intl / mbstring.
    'locale' => 'fr_FR',

    // Encodage global des réponses textuelles.
    'charset' => 'UTF-8',

    // Préfixe d'URL (laisser vide lorsque l'application est servie à la racine).
    'base_url' => '',

    // Chemins internes, relatifs à la racine du projet.
    'paths' => [
        'views'    => 'src/Views',
        'data'     => 'data',
        'database' => 'data/cv.sqlite',
        'cv'       => 'data/cv.json',
        'messages' => 'data/messages',
        'logs'     => 'data/logs/app.log',
    ],

    // Configuration de l'interface d'administration.
    // L'adresse e-mail sert uniquement à créer le compte initial au tout
    // premier lancement ; le mot de passe temporaire est généré puis écrit
    // dans le journal applicatif (data/logs/app.log).
    'admin' => [
        'email' => 'gaetan.wilbert@outlook.fr',
    ],
];
