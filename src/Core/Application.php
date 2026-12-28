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
use App\Controllers\AdminEducationController;
use App\Controllers\AdminExperienceController;
use App\Controllers\AdminHobbyController;
use App\Controllers\AdminIdentityController;
use App\Controllers\AdminLanguageController;
use App\Controllers\AdminProjectController;
use App\Controllers\AdminSkillController;
use App\Controllers\ContactController;
use App\Controllers\CvController;
use App\Controllers\ErrorController;
use App\Controllers\FormationController;
use App\Controllers\HomeController;
use App\Database\Connection;
use App\Database\Migrations\AddCategoryMetaAndFormationType;
use App\Database\Migrations\AddEducationEnCoursColumn;
use App\Database\Migrations\AddEducationExperienceIconColumn;
use App\Database\Migrations\AddEducationNiveauColumn;
use App\Database\Migrations\CreateAdminSchema;
use App\Database\Migrations\CreateContactMessageSchema;
use App\Database\Migrations\CreateContentSchema;
use App\Database\Migrations\CreateEducationCategorySchema;
use App\Database\Migrations\CreateEducationSchema;
use App\Database\Migrations\CreateLanguageSchema;
use App\Database\Migrations\CreateProjectSchema;
use App\Database\Migrations\ReindexSkillPositions;
use App\Database\Migrations\SeedContent;
use App\Database\Migrations\SeedEducationExperienceIcons;
use App\Database\Migrations\SeedStaticContent;
use App\Database\Migrator;
use App\Repositories\AdminUserRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\ContactMessageRepository;
use App\Repositories\EducationCategoryRepository;
use App\Repositories\EducationRepository;
use App\Repositories\ExperienceRepository;
use App\Repositories\HobbyRepository;
use App\Repositories\IdentityRepository;
use App\Repositories\LanguageRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\SkillRepository;
use App\Services\AuthService;
use App\Services\CategoryService;
use App\Services\ContactService;
use App\Services\CvService;
use App\Services\DashboardService;
use App\Services\EducationService;
use App\Services\ExperienceService;
use App\Services\HobbyService;
use App\Services\IdentityService;
use App\Services\LanguageService;
use App\Services\ProjectService;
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
            FormationController::class       => new FormationController($view, $this->createEducationService()),
            ErrorController::class           => new ErrorController($view, $this->logger()),
            AdminAuthController::class       => new AdminAuthController($view, $this->authService()),
            AdminDashboardController::class  => new AdminDashboardController($view, $this->authService(), $this->createDashboardService()),
            AdminSkillController::class      => new AdminSkillController($view, $this->authService(), $this->createSkillService(), $this->createCategoryService()),
            AdminEducationController::class  => new AdminEducationController($view, $this->authService(), $this->createEducationService(), $this->createCategoryService()),
            AdminExperienceController::class => new AdminExperienceController($view, $this->authService(), $this->createExperienceService()),
            AdminHobbyController::class      => new AdminHobbyController($view, $this->authService(), $this->createHobbyService(), $this->createCategoryService()),
            AdminProjectController::class    => new AdminProjectController($view, $this->authService(), $this->createProjectService()),
            AdminLanguageController::class   => new AdminLanguageController($view, $this->authService(), $this->createLanguageService()),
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
            new CreateEducationSchema(),
            new CreateProjectSchema(),
            new CreateLanguageSchema(),
            new CreateContactMessageSchema(),
            new SeedStaticContent(),
            new AddEducationNiveauColumn(),
            new AddEducationEnCoursColumn(),
            new ReindexSkillPositions(),
            new AddCategoryMetaAndFormationType(),
            new CreateEducationCategorySchema(),
            new AddEducationExperienceIconColumn(),
            new SeedEducationExperienceIcons(),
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
     * Retourne la connexion unique à la base de données MySQL.
     *
     * @return Connection
     */
    private function database(): Connection
    {
        if ($this->connection === null) {
            $this->connection = new Connection(
                (string) Config::get('database.host', '127.0.0.1'),
                (int) Config::get('database.port', 3306),
                (string) Config::get('database.name', 'cv_gaetan_wilbert'),
                (string) Config::get('database.user', 'root'),
                (string) Config::get('database.password', ''),
                (string) Config::get('database.charset', 'utf8mb4'),
            );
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
     * Construit le service des formations.
     *
     * @return EducationService
     */
    private function createEducationService(): EducationService
    {
        return new EducationService(
            new EducationRepository($this->database()),
            new EducationCategoryRepository($this->database()),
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
     * Construit le service des projets.
     *
     * @return ProjectService
     */
    private function createProjectService(): ProjectService
    {
        return new ProjectService(new ProjectRepository($this->database()));
    }

    /**
     * Construit le service des langues.
     *
     * @return LanguageService
     */
    private function createLanguageService(): LanguageService
    {
        return new LanguageService(new LanguageRepository($this->database()));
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
            new EducationRepository($this->database()),
            new ProjectRepository($this->database()),
            new LanguageRepository($this->database()),
        );
    }

    /**
     * Construit le service du CV.
     *
     * @return CvService
     */
    private function createCvService(): CvService
    {
        // Tout le contenu du CV est lu depuis la base de données : aucune
        // donnée n'est plus issue d'un fichier statique au format JSON.
        return new CvService(
            new IdentityRepository($this->database()),
            new SkillRepository($this->database()),
            new ExperienceRepository($this->database()),
            new HobbyRepository($this->database()),
            new EducationRepository($this->database()),
            new ProjectRepository($this->database()),
            new LanguageRepository($this->database()),
        );
    }

    /**
     * Construit le service de contact.
     *
     * @return ContactService
     */
    private function createContactService(): ContactService
    {
        return new ContactService(new ContactMessageRepository($this->database()), $this->logger());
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
