<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Application.php
 *  Rôle     : Bootstrap de l'application (config, autoloader, routes, dispatch).
 *  Couche   : Core
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Core;

use App\Contracts\ControllerInterface;
use App\Contracts\ResponseInterface;
use App\Controllers\AdminAuthController;
use App\Controllers\AdminCategoryController;
use App\Controllers\AdminDashboardController;
use App\Controllers\AdminExperienceController;
use App\Controllers\AdminHobbyController;
use App\Controllers\AdminIdentityController;
use App\Controllers\AdminSkillController;
use App\Controllers\ContactController;
use App\Controllers\CvController;
use App\Controllers\ErrorController;
use App\Controllers\HomeController;
use App\Database\Connection;
use App\Database\Migrations\CreateAdminSchema;
use App\Database\Migrations\CreateContentSchema;
use App\Database\Migrations\SeedContent;
use App\Database\Migrator;
use App\Repositories\AdminUserRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\ContactMessageRepository;
use App\Repositories\CvRepository;
use App\Repositories\ExperienceRepository;
use App\Repositories\HobbyRepository;
use App\Repositories\IdentityRepository;
use App\Repositories\SkillRepository;
use App\Services\AuthService;
use App\Services\CategoryService;
use App\Services\ContactService;
use App\Services\CvService;
use App\Services\DashboardService;
use App\Services\ExperienceService;
use App\Services\HobbyService;
use App\Services\IdentityService;
use App\Services\SkillService;
use App\Utils\Config;
use App\Utils\Logger;

/**
 * Point d'assemblage : charge la configuration, construit les dépendances,
 * route la requête et émet la réponse.
 */
final class Application
{
    /**
     * Journal applicatif (créé paresseusement, une fois la configuration
     * chargée, afin de résoudre correctement le chemin des journaux).
     *
     * @var Logger|null
     */
    private ?Logger $logger = null;

    /**
     * Connexion unique à la base de données (ouverte paresseusement).
     *
     * @var Connection|null
     */
    private ?Connection $connection = null;

    /**
     * Service d'authentification partagé (session unique par requête).
     *
     * @var AuthService|null
     */
    private ?AuthService $authService = null;

    /**
     * @param string $basePath Racine absolue du projet.
     */
    public function __construct(
        private readonly string $basePath,
    ) {
    }

    /**
     * Démarre l'application et émet la réponse HTTP.
     *
     * @return void
     */
    public function run(): void
    {
        $this->loadConfiguration();
        $this->configureEnvironment();

        $request = Request::fromGlobals();

        try {
            // Initialisation automatique de la base (création + migrations)
            // puis provisionnement du compte d'administration au premier
            // lancement : aucune intervention manuelle n'est requise.
            $this->bootstrapDatabase();

            $response = $this->createRouter()->dispatch($request);
        } catch (\Throwable $exception) {
            // Filet de sécurité : aucune exception ne doit atteindre le
            // visiteur. L'incident est journalisé puis une page 500 est servie.
            $this->logger()->error('Exception non capturée', [
                'message' => $exception->getMessage(),
                'file'    => $exception->getFile(),
                'line'    => $exception->getLine(),
                'trace'   => $exception->getTraceAsString(),
            ]);

            $response = $this->createController(ErrorController::class)->serverError($request, $exception);
        }

        $response->send();
    }

    /**
     * Charge la configuration applicative.
     *
     * @return void
     */
    private function loadConfiguration(): void
    {
        Config::load($this->basePath . '/config/app.php');
    }

    /**
     * Applique fuseau horaire, locale et niveau de reporting d'erreurs.
     *
     * @return void
     */
    private function configureEnvironment(): void
    {
        date_default_timezone_set((string) Config::get('timezone', 'UTC'));

        if (function_exists('locale_set_default')) {
            locale_set_default((string) Config::get('locale', 'fr_FR'));
        }

        $debug = (bool) Config::get('debug', false);

        // En production (debug = false), aucune erreur n'est affichée : tout
        // est journalisé dans data/logs/app.log.
        ini_set('display_errors', $debug ? '1' : '0');
        error_reporting($debug ? E_ALL : 0);
    }

    /**
     * Construit le routeur avec la table de routage et la fabrique de contrôleurs.
     *
     * @return Router
     */
    private function createRouter(): Router
    {
        /** @var array<int, array{method: string, path: string, controller: class-string, action: string}> $routes */
        $routes = require $this->basePath . '/config/routes.php';

        $factory = fn (string $class): ControllerInterface => $this->createController($class);

        return new Router($routes, $factory, ErrorController::class, 'notFound');
    }

    /**
     * Instancie un contrôleur et lui injecte ses dépendances.
     *
     * @param class-string $class Nom de classe du contrôleur.
     *
     * @return ControllerInterface
     *
     * @throws \InvalidArgumentException Si le contrôleur est inconnu.
     */
    private function createController(string $class): ControllerInterface
    {
        $view = new View($this->path('views'));

        return match ($class) {
            HomeController::class            => new HomeController($view, $this->createCvService()),
            CvController::class              => new CvController($view, $this->createCvService()),
            ContactController::class         => new ContactController($view, $this->createContactService()),
            ErrorController::class           => new ErrorController($view, $this->logger()),
            AdminAuthController::class       => new AdminAuthController($view, $this->authService()),
            AdminDashboardController::class  => new AdminDashboardController($view, $this->authService(), $this->createDashboardService()),
            AdminSkillController::class      => new AdminSkillController($view, $this->authService(), $this->createSkillService(), $this->createCategoryService()),
            AdminExperienceController::class => new AdminExperienceController($view, $this->authService(), $this->createExperienceService()),
            AdminHobbyController::class      => new AdminHobbyController($view, $this->authService(), $this->createHobbyService(), $this->createCategoryService()),
            AdminCategoryController::class   => new AdminCategoryController($view, $this->authService(), $this->createCategoryService()),
            AdminIdentityController::class   => new AdminIdentityController($view, $this->authService(), $this->createIdentityService()),
            default                          => throw new \InvalidArgumentException(sprintf('Contrôleur inconnu : %s', $class)),
        };
    }

    /**
     * Initialise la base de données et provisionne le compte d'administration.
     *
     * Au premier lancement, la base et l'ensemble des tables, contraintes et
     * index sont créés automatiquement ; les lancements suivants n'appliquent
     * que les migrations manquantes (mise à jour automatique du schéma). Un
     * compte administrateur est créé s'il n'en existe aucun, avec un mot de
     * passe temporaire consigné dans le journal applicatif.
     *
     * @return void
     */
    private function bootstrapDatabase(): void
    {
        $migrator = new Migrator($this->database(), [
            new CreateContentSchema(),
            new CreateAdminSchema(),
            new SeedContent(),
        ]);

        $migrator->migrate();

        $email     = (string) Config::get('admin.email', '');
        $temporary = $this->authService()->provisionIfEmpty($email);

        if ($temporary !== null) {
            // Le mot de passe n'apparaît jamais dans l'interface : il n'est
            // communiqué qu'ici, une seule fois, dans le journal protégé.
            $this->logger()->info('Compte administrateur initial créé', [
                'email'                   => $email,
                'mot_de_passe_temporaire' => $temporary,
            ]);
        }
    }

    /**
     * Retourne le journal applicatif, en le créant au premier accès.
     *
     * La création est différée après le chargement de la configuration : le
     * chemin des journaux (paths.logs) n'est connu qu'à ce moment.
     *
     * @return Logger
     */
    private function logger(): Logger
    {
        if ($this->logger === null) {
            $this->logger = new Logger($this->path('logs'));
        }

        return $this->logger;
    }

    /**
     * Retourne la connexion unique à la base de données.
     *
     * @return Connection
     */
    private function database(): Connection
    {
        if ($this->connection === null) {
            $this->connection = new Connection($this->path('database'));
        }

        return $this->connection;
    }

    /**
     * Retourne le service d'authentification (instance unique par requête).
     *
     * @return AuthService
     */
    private function authService(): AuthService
    {
        if ($this->authService === null) {
            $this->authService = new AuthService(new AdminUserRepository($this->database()));
        }

        return $this->authService;
    }

    /**
     * Construit le service des compétences.
     *
     * @return SkillService
     */
    private function createSkillService(): SkillService
    {
        return new SkillService(
            new SkillRepository($this->database()),
            new CategoryRepository($this->database()),
        );
    }

    /**
     * Construit le service des expériences professionnelles.
     *
     * @return ExperienceService
     */
    private function createExperienceService(): ExperienceService
    {
        return new ExperienceService(new ExperienceRepository($this->database()));
    }

    /**
     * Construit le service des loisirs.
     *
     * @return HobbyService
     */
    private function createHobbyService(): HobbyService
    {
        return new HobbyService(
            new HobbyRepository($this->database()),
            new CategoryRepository($this->database()),
        );
    }

    /**
     * Construit le service des catégories.
     *
     * @return CategoryService
     */
    private function createCategoryService(): CategoryService
    {
        return new CategoryService(new CategoryRepository($this->database()));
    }

    /**
     * Construit le service des informations d'identité.
     *
     * @return IdentityService
     */
    private function createIdentityService(): IdentityService
    {
        return new IdentityService(new IdentityRepository($this->database()));
    }

    /**
     * Construit le service du tableau de bord.
     *
     * @return DashboardService
     */
    private function createDashboardService(): DashboardService
    {
        return new DashboardService(
            new SkillRepository($this->database()),
            new ExperienceRepository($this->database()),
            new HobbyRepository($this->database()),
            new CategoryRepository($this->database()),
        );
    }

    /**
     * Construit le service du CV.
     *
     * @return CvService
     */
    private function createCvService(): CvService
    {
        // Le contenu éditable (identité, compétences, expériences, loisirs) vient
        // de la base de données ; les rubriques statiques (formations, projets,
        // langues) restent lues dans le fichier JSON.
        return new CvService(
            new IdentityRepository($this->database()),
            new SkillRepository($this->database()),
            new ExperienceRepository($this->database()),
            new HobbyRepository($this->database()),
            new CvRepository($this->path('cv')),
        );
    }

    /**
     * Construit le service de contact.
     *
     * @return ContactService
     */
    private function createContactService(): ContactService
    {
        return new ContactService(new ContactMessageRepository($this->path('messages')), $this->logger());
    }

    /**
     * Résout un chemin interne en chemin absolu.
     *
     * @param string $key Clé de configuration (ex. « views », « cv »).
     *
     * @return string
     */
    private function path(string $key): string
    {
        $relative = (string) Config::get('paths.' . $key, '');

        return $this->basePath . '/' . ltrim($relative, '/');
    }
}
