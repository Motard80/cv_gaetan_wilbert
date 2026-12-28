<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : routes.php
 *  Rôle     : Table de routage de l'application.
 *  Couche   : Configuration
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Chaque entrée décrit une route statique :
 *    - method     : verbe HTTP attendu (GET, POST, ...) ;
 *    - path       : chemin normalisé (sans slash final) ;
 *    - controller : nom complet de la classe contrôleur (FQCN) ;
 *    - action     : méthode publique à invoquer sur le contrôleur.
 *
 *  Le routeur (App\Core\Router) ne connaît que l'interface ControllerInterface :
 *  il instancie la classe via une fabrique puis appelle dynamiquement l'action.
 */

declare(strict_types=1);

use App\Controllers\AdminAuthController;
use App\Controllers\AdminCategoryController;
use App\Controllers\AdminDashboardController;
use App\Controllers\AdminEducationController;
use App\Controllers\AdminExperienceController;
use App\Controllers\AdminHobbyController;
use App\Controllers\AdminIdentityController;
use App\Controllers\AdminLanguageController;
use App\Controllers\AdminProjectController;
use App\Controllers\AdminSkillController;
use App\Controllers\ContactController;
use App\Controllers\CvController;
use App\Controllers\FormationController;
use App\Controllers\HomeController;

return [
    [
        'method'     => 'GET',
        'path'       => '/',
        'controller' => HomeController::class,
        'action'     => 'index',
    ],
    [
        'method'     => 'GET',
        'path'       => '/cv',
        'controller' => CvController::class,
        'action'     => 'index',
    ],
    [
        'method'     => 'GET',
        'path'       => '/cv/print',
        'controller' => CvController::class,
        'action'     => 'printVersion',
    ],
    [
        'method'     => 'GET',
        'path'       => '/api/cv',
        'controller' => CvController::class,
        'action'     => 'api',
    ],
    [
        'method'     => 'GET',
        'path'       => '/formations',
        'controller' => FormationController::class,
        'action'     => 'index',
    ],
    [
        'method'     => 'GET',
        'path'       => '/contact',
        'controller' => ContactController::class,
        'action'     => 'index',
    ],
    [
        'method'     => 'POST',
        'path'       => '/contact',
        'controller' => ContactController::class,
        'action'     => 'store',
    ],

    // -------------------------------------------------------------------------
    //  Interface d'administration
    // -------------------------------------------------------------------------
    // Authentification. La page de connexion est la seule action accessible
    // sans session ; toutes les autres routes admin sont protégées par le
    // garde d'authentification du contrôleur.
    [
        'method'     => 'GET',
        'path'       => '/admin/login',
        'controller' => AdminAuthController::class,
        'action'     => 'login',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/login',
        'controller' => AdminAuthController::class,
        'action'     => 'authenticate',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/logout',
        'controller' => AdminAuthController::class,
        'action'     => 'logout',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/password',
        'controller' => AdminAuthController::class,
        'action'     => 'password',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/password',
        'controller' => AdminAuthController::class,
        'action'     => 'updatePassword',
    ],

    // Tableau de bord.
    [
        'method'     => 'GET',
        'path'       => '/admin',
        'controller' => AdminDashboardController::class,
        'action'     => 'index',
    ],

    // Compétences.
    [
        'method'     => 'GET',
        'path'       => '/admin/competences',
        'controller' => AdminSkillController::class,
        'action'     => 'index',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/competences/nouvelle',
        'controller' => AdminSkillController::class,
        'action'     => 'create',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/competences',
        'controller' => AdminSkillController::class,
        'action'     => 'store',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/competences/{id}/modifier',
        'controller' => AdminSkillController::class,
        'action'     => 'edit',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/competences/{id}',
        'controller' => AdminSkillController::class,
        'action'     => 'update',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/competences/{id}/supprimer',
        'controller' => AdminSkillController::class,
        'action'     => 'confirm',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/competences/{id}/supprimer',
        'controller' => AdminSkillController::class,
        'action'     => 'destroy',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/competences/{id}/monter',
        'controller' => AdminSkillController::class,
        'action'     => 'moveUp',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/competences/{id}/descendre',
        'controller' => AdminSkillController::class,
        'action'     => 'moveDown',
    ],

    // Expériences professionnelles.
    [
        'method'     => 'GET',
        'path'       => '/admin/experiences',
        'controller' => AdminExperienceController::class,
        'action'     => 'index',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/experiences/nouvelle',
        'controller' => AdminExperienceController::class,
        'action'     => 'create',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/experiences',
        'controller' => AdminExperienceController::class,
        'action'     => 'store',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/experiences/{id}/modifier',
        'controller' => AdminExperienceController::class,
        'action'     => 'edit',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/experiences/{id}',
        'controller' => AdminExperienceController::class,
        'action'     => 'update',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/experiences/{id}/supprimer',
        'controller' => AdminExperienceController::class,
        'action'     => 'confirm',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/experiences/{id}/supprimer',
        'controller' => AdminExperienceController::class,
        'action'     => 'destroy',
    ],

    // Formations.
    [
        'method'     => 'GET',
        'path'       => '/admin/formations',
        'controller' => AdminEducationController::class,
        'action'     => 'index',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/formations/nouvelle',
        'controller' => AdminEducationController::class,
        'action'     => 'create',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/formations',
        'controller' => AdminEducationController::class,
        'action'     => 'store',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/formations/{id}/modifier',
        'controller' => AdminEducationController::class,
        'action'     => 'edit',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/formations/{id}',
        'controller' => AdminEducationController::class,
        'action'     => 'update',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/formations/{id}/supprimer',
        'controller' => AdminEducationController::class,
        'action'     => 'confirm',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/formations/{id}/supprimer',
        'controller' => AdminEducationController::class,
        'action'     => 'destroy',
    ],

    // Projets.
    [
        'method'     => 'GET',
        'path'       => '/admin/projets',
        'controller' => AdminProjectController::class,
        'action'     => 'index',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/projets/nouveau',
        'controller' => AdminProjectController::class,
        'action'     => 'create',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/projets',
        'controller' => AdminProjectController::class,
        'action'     => 'store',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/projets/{id}/modifier',
        'controller' => AdminProjectController::class,
        'action'     => 'edit',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/projets/{id}',
        'controller' => AdminProjectController::class,
        'action'     => 'update',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/projets/{id}/supprimer',
        'controller' => AdminProjectController::class,
        'action'     => 'confirm',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/projets/{id}/supprimer',
        'controller' => AdminProjectController::class,
        'action'     => 'destroy',
    ],

    // Langues.
    [
        'method'     => 'GET',
        'path'       => '/admin/langues',
        'controller' => AdminLanguageController::class,
        'action'     => 'index',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/langues/nouvelle',
        'controller' => AdminLanguageController::class,
        'action'     => 'create',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/langues',
        'controller' => AdminLanguageController::class,
        'action'     => 'store',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/langues/{id}/modifier',
        'controller' => AdminLanguageController::class,
        'action'     => 'edit',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/langues/{id}',
        'controller' => AdminLanguageController::class,
        'action'     => 'update',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/langues/{id}/supprimer',
        'controller' => AdminLanguageController::class,
        'action'     => 'confirm',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/langues/{id}/supprimer',
        'controller' => AdminLanguageController::class,
        'action'     => 'destroy',
    ],

    // Loisirs.
    [
        'method'     => 'GET',
        'path'       => '/admin/loisirs',
        'controller' => AdminHobbyController::class,
        'action'     => 'index',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/loisirs/nouveau',
        'controller' => AdminHobbyController::class,
        'action'     => 'create',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/loisirs',
        'controller' => AdminHobbyController::class,
        'action'     => 'store',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/loisirs/{id}/modifier',
        'controller' => AdminHobbyController::class,
        'action'     => 'edit',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/loisirs/{id}',
        'controller' => AdminHobbyController::class,
        'action'     => 'update',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/loisirs/{id}/supprimer',
        'controller' => AdminHobbyController::class,
        'action'     => 'confirm',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/loisirs/{id}/supprimer',
        'controller' => AdminHobbyController::class,
        'action'     => 'destroy',
    ],

    // Catégories et sous-catégories (partagées entre compétences et loisirs).
    [
        'method'     => 'GET',
        'path'       => '/admin/categories',
        'controller' => AdminCategoryController::class,
        'action'     => 'index',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/categories/nouvelle',
        'controller' => AdminCategoryController::class,
        'action'     => 'create',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/categories',
        'controller' => AdminCategoryController::class,
        'action'     => 'store',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/categories/{id}/modifier',
        'controller' => AdminCategoryController::class,
        'action'     => 'edit',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/categories/{id}',
        'controller' => AdminCategoryController::class,
        'action'     => 'update',
    ],
    [
        'method'     => 'GET',
        'path'       => '/admin/categories/{id}/supprimer',
        'controller' => AdminCategoryController::class,
        'action'     => 'confirm',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/categories/{id}/supprimer',
        'controller' => AdminCategoryController::class,
        'action'     => 'destroy',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/categories/{id}/monter',
        'controller' => AdminCategoryController::class,
        'action'     => 'moveUp',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/categories/{id}/descendre',
        'controller' => AdminCategoryController::class,
        'action'     => 'moveDown',
    ],

    // Informations d'identité.
    [
        'method'     => 'GET',
        'path'       => '/admin/identite',
        'controller' => AdminIdentityController::class,
        'action'     => 'edit',
    ],
    [
        'method'     => 'POST',
        'path'       => '/admin/identite',
        'controller' => AdminIdentityController::class,
        'action'     => 'update',
    ],
];
