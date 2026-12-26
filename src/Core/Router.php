<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Router.php
 *  Rôle     : Résolution d'une route en contrôleur + action.
 *  Couche   : Core
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le routeur ne connaît aucune classe concrète de contrôleur : il reçoit une
 *  fabrique de contrôleurs et manipule uniquement l'interface ControllerInterface.
 *
 *  Il gère deux familles de routes :
 *    - les routes statiques (« /admin/competences »), comparées littéralement ;
 *    - les routes dynamiques (« /admin/competences/{id}/modifier ») dont les
 *      segments entre accolades sont extraits et transmis à la requête.
 */

declare(strict_types=1);

namespace App\Core;

use App\Contracts\ControllerInterface;
use App\Contracts\ResponseInterface;

/**
 * Fait correspondre une requête à un contrôleur et une action.
 */
final class Router
{
    /**
     * @param array<int, array{method: string, path: string, controller: class-string, action: string}> $routes
     *        Table de routage.
     * @param \Closure(string): ControllerInterface $controllerFactory
     *        Fabrique instanciant un contrôleur à partir de son nom de classe.
     * @param class-string $notFoundController Contrôleur chargé de la page 404.
     * @param string       $notFoundAction     Action appelée pour la page 404.
     */
    public function __construct(
        private readonly array $routes,
        private readonly \Closure $controllerFactory,
        private readonly string $notFoundController,
        private readonly string $notFoundAction = 'notFound',
    ) {
    }

    /**
     * Recherche la route correspondant à un verbe et un chemin.
     *
     * Les routes statiques sont évaluées en premier afin qu'un chemin littéral
     * prime toujours sur un motif dynamique potentiellement ambigu.
     *
     * @param string $method Verbe HTTP.
     * @param string $path   Chemin normalisé.
     *
     * @return array{method: string, path: string, controller: class-string, action: string, params?: array<string, string>}|null
     */
    public function match(string $method, string $path): ?array
    {
        $method = strtoupper($method);

        // 1) Routes statiques : correspondance exacte.
        foreach ($this->routes as $route) {
            if (strtoupper($route['method']) !== $method) {
                continue;
            }

            if (!str_contains($route['path'], '{') && $route['path'] === $path) {
                return $route;
            }
        }

        // 2) Routes dynamiques : extraction des segments variables.
        foreach ($this->routes as $route) {
            if (strtoupper($route['method']) !== $method) {
                continue;
            }

            if (!str_contains($route['path'], '{')) {
                continue;
            }

            $params = $this->matchPattern($route['path'], $path);

            if ($params !== null) {
                $route['params'] = $params;

                return $route;
            }
        }

        return null;
    }

    /**
     * Traite une requête et retourne la réponse associée.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function dispatch(Request $request): ResponseInterface
    {
        $route = $this->match($request->getMethod(), $request->getPath());

        if ($route === null) {
            // Aucune route trouvée : on délègue au contrôleur d'erreur (404).
            return $this->invoke($this->notFoundController, $this->notFoundAction, $request);
        }

        $params = $route['params'] ?? [];

        if ($params !== []) {
            // Les segments dynamiques sont injectés dans la requête avant
            // l'invocation de l'action.
            $request = $request->withRouteParams($params);
        }

        return $this->invoke($route['controller'], $route['action'], $request);
    }

    /**
     * Compare un motif de route dynamique à un chemin et extrait les segments.
     *
     * @param string $pattern Motif (ex. « /admin/competences/{id}/modifier »).
     * @param string $path    Chemin à tester.
     *
     * @return array<string, string>|null Paramètres extraits, ou null si non conforme.
     */
    private function matchPattern(string $pattern, string $path): ?array
    {
        // Découpage du motif afin d'échapper le littéral tout en préservant
        // les groupes dynamiques.
        $parts = preg_split('#(\{[a-zA-Z_][a-zA-Z0-9_]*\})#', $pattern, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return null;
        }

        $regex = '';

        foreach ($parts as $part) {
            if (preg_match('#^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$#', $part, $matches) === 1) {
                // Un segment variable ne peut jamais contenir de slash.
                $regex .= '(?P<' . $matches[1] . '>[^/]+)';
            } else {
                $regex .= preg_quote($part, '#');
            }
        }

        if (preg_match('#^' . $regex . '$#', $path, $matches) !== 1) {
            return null;
        }

        $params = [];
        foreach ($matches as $key => $value) {
            if (is_string($key)) {
                $params[$key] = $value;
            }
        }

        return $params;
    }

    /**
     * Instancie le contrôleur et invoque l'action demandée.
     *
     * @param class-string $controller Nom de classe du contrôleur.
     * @param string       $action     Action à invoquer.
     * @param Request      $request    Requête entrante.
     *
     * @return ResponseInterface
     *
     * @throws \RuntimeException Si l'action est introuvable.
     */
    private function invoke(string $controller, string $action, Request $request): ResponseInterface
    {
        /** @var ControllerInterface $instance */
        $instance = ($this->controllerFactory)($controller);

        if (!method_exists($instance, $action)) {
            throw new \RuntimeException(sprintf('Action « %s » introuvable sur %s.', $action, $controller));
        }

        // Appel dynamique : le routeur ignore la classe concrète du contrôleur.
        return $instance->{$action}($request);
    }
}
