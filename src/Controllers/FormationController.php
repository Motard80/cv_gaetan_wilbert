<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : FormationController.php
 *  Rôle     : Contrôleur public de la page des formations.
 *  Couche   : Controllers
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Page dédiée à la navigation dans les formations par catégorie et
 *  sous-catégorie : arborescence claire, filtres et liens de navigation. Le
 *  contrôleur se contente d'orchestrer : il lit les critères de la requête,
 *  sollicite le service puis transmet les données à la vue.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ResponseInterface;
use App\Core\AbstractController;
use App\Core\Request;
use App\Core\View;
use App\Services\EducationService;

/**
 * Affiche la page publique des formations.
 */
final class FormationController extends AbstractController
{
    /**
     * @param View             $view      Moteur de rendu.
     * @param EducationService $education Service des formations.
     */
    public function __construct(
        View $view,
        private readonly EducationService $education,
    ) {
        parent::__construct($view);
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'formations';
    }

    /**
     * Affiche les formations filtrées et l'arborescence de navigation.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function index(Request $request): ResponseInterface
    {
        $query      = trim((string) $request->query('q', ''));
        $categoryId = (int) $request->query('categorie_id', 0);

        $criteria = [];

        if ($query !== '') {
            $criteria['q'] = $query;
        }

        if ($categoryId > 0) {
            $criteria['categorie_id'] = $categoryId;
        }

        $formations = $this->education->list($criteria);

        return $this->render('formations/index', [
            'title'                 => 'Formations',
            'description'           => 'Parcourir les formations et certifications par catégorie et sous-catégorie.',
            'currentPath'           => $request->getPath(),
            'formations'            => $formations,
            'navigation'            => $this->education->navigationTree(),
            'categoriesByEducation' => $this->education->categoriesByEducation($formations),
            'query'                 => $query,
            'activeCategory'        => $categoryId,
            'total'                 => $this->education->count(),
        ]);
    }
}
