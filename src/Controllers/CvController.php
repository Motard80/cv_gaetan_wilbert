<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : CvController.php
 *  Rôle     : Contrôleur du CV (HTML, version imprimable, API JSON).
 *  Couche   : Controllers
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ResponseInterface;
use App\Core\AbstractController;
use App\Core\Request;
use App\Core\View;
use App\Services\CvService;

/**
 * Expose le CV complet sous trois formats : page web, page imprimable, JSON.
 */
final class CvController extends AbstractController
{
    /**
     * @param View      $view      Moteur de rendu (transmis au parent).
     * @param CvService $cvService Service métier du CV.
     */
    public function __construct(
        View $view,
        private readonly CvService $cvService,
    ) {
        parent::__construct($view);
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'cv';
    }

    /**
     * Affiche le CV complet en HTML.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function index(Request $request): ResponseInterface
    {
        return $this->render('cv/index', $this->buildCvData($request, 'CV', 'CV complet'));
    }

    /**
     * Affiche la version imprimable du CV.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function printVersion(Request $request): ResponseInterface
    {
        return $this->render('cv/print', $this->buildCvData($request, 'Version imprimable', 'Version imprimable du CV'));
    }

    /**
     * Retourne le CV au format JSON.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function api(Request $request): ResponseInterface
    {
        return $this->json($this->cvService->toArray());
    }

    /**
     * Prépare les données communes aux vues du CV.
     *
     * @param Request $request     Requête entrante.
     * @param string  $title       Titre de la page.
     * @param string  $description Description de la page.
     *
     * @return array<string, mixed>
     */
    private function buildCvData(Request $request, string $title, string $description): array
    {
        $cv = $this->cvService->getAll();

        return [
            'title'            => $title,
            'description'      => $description,
            'currentPath'      => $request->getPath(),
            'identity'         => $cv['identity'],
            'experiences'      => $cv['experiences'],
            'education'        => $cv['education'],
            'skillsByCategory' => $cv['skillsByCategory'],
            'hobbies'          => $cv['hobbies'],
            'projects'         => $cv['projects'],
            'languages'        => $cv['languages'],
        ];
    }
}
