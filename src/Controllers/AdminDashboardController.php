<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AdminDashboardController.php
 *  Rôle     : Contrôleur du tableau de bord d'administration.
 *  Couche   : Controllers
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ResponseInterface;
use App\Core\AbstractAdminController;
use App\Core\Request;
use App\Core\View;
use App\Services\AuthService;
use App\Services\DashboardService;

/**
 * Affiche le tableau de bord et le résumé des contenus.
 */
final class AdminDashboardController extends AbstractAdminController
{
    /**
     * @param View             $view      Moteur de rendu.
     * @param AuthService      $auth      Service d'authentification.
     * @param DashboardService $dashboard Service des statistiques.
     */
    public function __construct(
        View $view,
        AuthService $auth,
        private readonly DashboardService $dashboard,
    ) {
        parent::__construct($view, $auth);
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'admin-dashboard';
    }

    /**
     * Affiche le tableau de bord.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function index(Request $request): ResponseInterface
    {
        $guard = $this->guard();

        if ($guard !== null) {
            return $guard;
        }

        return $this->renderAdmin('admin/dashboard/index', [
            'title'       => 'Tableau de bord',
            'currentPath' => $request->getPath(),
            'summary'     => $this->dashboard->summary(),
        ]);
    }
}
