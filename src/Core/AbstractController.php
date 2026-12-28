<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AbstractController.php
 *  Rôle     : Contrôleur de base (abstrait) : orchestration Requête -> Service -> Réponse.
 *  Couche   : Core
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Un contrôleur ne contient AUCUNE logique métier et AUCUNE requête SQL : il
 *  reçoit une requête, sollicite un service, puis retourne une réponse.
 */

declare(strict_types=1);

namespace App\Core;

use App\Contracts\ControllerInterface;
use App\Http\HtmlResponse;
use App\Http\JsonResponse;
use App\Http\RedirectResponse;
use App\Utils\Config;
use App\Utils\Url;

/**
 * Fournit aux contrôleurs les fabriques de réponses (rendu de vue, JSON,
 * redirection) ainsi que le moteur de rendu.
 */
abstract class AbstractController implements ControllerInterface
{
    /**
     * @param View $view Moteur de rendu des vues.
     */
    public function __construct(
        protected readonly View $view,
    ) {
    }

    /**
     * Rend une vue dans un layout et retourne une réponse HTML.
     *
     * @param string               $template Vue à rendre (ex. « home/index »).
     * @param array<string, mixed> $data     Données transmises à la vue.
     * @param string               $layout   Layout à utiliser.
     *
     * @return HtmlResponse
     */
    protected function render(string $template, array $data = [], string $layout = 'layouts/base'): HtmlResponse
    {
        // Variables communes injectées automatiquement dans chaque vue.
        $data['title']  ??= '';
        $data['appName'] = (string) Config::get('name', 'CV');

        return new HtmlResponse($this->view->render($template, $data, $layout));
    }

    /**
     * Retourne une réponse JSON.
     *
     * @param array<string, mixed> $data   Données à sérialiser.
     * @param int                  $status Code de statut HTTP.
     *
     * @return JsonResponse
     */
    protected function json(array $data, int $status = 200): JsonResponse
    {
        return new JsonResponse($data, $status);
    }

    /**
     * Retourne une réponse de redirection.
     *
     * @param string $url    URL de destination.
     * @param int    $status Code de statut HTTP.
     *
     * @return RedirectResponse
     */
    protected function redirect(string $url, int $status = 303): RedirectResponse
    {
        // Les URL de redirection sont écrites à la racine (« /admin ») : on les
        // préfixe par le chemin de base pour un déploiement en sous-dossier.
        return new RedirectResponse(Url::to($url), $status);
    }
}
