<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : HomeController.php
 *  Rôle     : Contrôleur de la page d'accueil.
 *  Couche   : Controllers
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le contrôleur orchestre uniquement : Requête -> Service -> Réponse.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ResponseInterface;
use App\Core\AbstractController;
use App\Core\Request;
use App\Services\CvService;

/**
 * Affiche la page d'accueil avec un aperçu du CV.
 */
final class HomeController extends AbstractController
{
    /**
     * @param \App\Core\View $view      Moteur de rendu (transmis au parent).
     * @param CvService      $cvService Service métier du CV.
     */
    public function __construct(
        \App\Core\View $view,
        private readonly CvService $cvService,
    ) {
        parent::__construct($view);
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'home';
    }

    /**
     * Affiche la page d'accueil.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function index(Request $request): ResponseInterface
    {
        $cv = $this->cvService->getAll();

        return $this->render('home/index', [
            'title'            => 'Accueil',
            'description'      => 'Aperçu du CV : identité, compétences et projets.',
            'currentPath'      => $request->getPath(),
            'identity'         => $cv['identity'],
            'skillsByCategory' => $cv['skillsByCategory'],
            'projects'         => $cv['projects'],
            'experiences'      => array_slice($cv['experiences'], 0, 2),
        ]);
    }
}
