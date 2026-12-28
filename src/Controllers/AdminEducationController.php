<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AdminEducationController.php
 *  Rôle     : Contrôleur d'administration des formations.
 *  Couche   : Controllers
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Liste, création, modification et suppression des formations, avec recherche
 *  et tri par date. Le module suit le même cycle de vie que les autres sections
 *  éditoriales (expériences, loisirs) : garde d'authentification, contrôle CSRF
 *  et messages flash identiques.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ResponseInterface;
use App\Core\AbstractAdminController;
use App\Core\Request;
use App\Core\View;
use App\Models\Education;
use App\Services\AuthService;
use App\Services\CategoryService;
use App\Services\EducationService;

/**
 * Gère le cycle de vie des formations.
 */
final class AdminEducationController extends AbstractAdminController
{
    /**
     * @param View             $view       Moteur de rendu.
     * @param AuthService      $auth       Service d'authentification.
     * @param EducationService $education  Service des formations.
     * @param CategoryService  $categories Service des catégories.
     */
    public function __construct(
        View $view,
        AuthService $auth,
        private readonly EducationService $education,
        private readonly CategoryService $categories,
    ) {
        parent::__construct($view, $auth);
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'admin-education';
    }

    /**
     * Liste les formations selon les critères de recherche.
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

        $criteria   = $this->criteria($request, ['q', 'niveau', 'en_cours', 'categorie_id', 'sort', 'dir']);
        $formations = $this->education->list($criteria);

        return $this->renderAdmin('admin/education/index', [
            'title'                 => 'Formation',
            'currentPath'           => $request->getPath(),
            'formations'            => $formations,
            'categoriesByEducation' => $this->education->categoriesByEducation($formations),
            'filters'               => $criteria,
            'niveaux'               => Education::NIVEAUX,
            'categories'            => $this->categories->tree('formation'),
        ]);
    }

    /**
     * Affiche le formulaire de création.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function create(Request $request): ResponseInterface
    {
        $guard = $this->guard();

        if ($guard !== null) {
            return $guard;
        }

        return $this->formView($request, null, [], []);
    }

    /**
     * Affiche le formulaire de modification.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function edit(Request $request): ResponseInterface
    {
        $guard = $this->guard();

        if ($guard !== null) {
            return $guard;
        }

        $education = $this->education->find($request->paramInt('id'));

        if ($education === null) {
            return $this->failure('Formation introuvable.', '/admin/formations');
        }

        return $this->formView($request, $education, [], []);
    }

    /**
     * Enregistre une nouvelle formation.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function store(Request $request): ResponseInterface
    {
        $guard = $this->guard();

        if ($guard !== null) {
            return $guard;
        }

        if (!$this->isCsrfValid($request)) {
            return $this->failure('Session expirée. Merci de renvoyer le formulaire.', '/admin/formations');
        }

        $result = $this->education->save(null, $request->allPost());

        if (!$result['success']) {
            return $this->formView($request, null, $result['errors'], $request->allPost());
        }

        return $this->success('La formation a bien été ajoutée.', '/admin/formations');
    }

    /**
     * Met à jour une formation existante.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function update(Request $request): ResponseInterface
    {
        $guard = $this->guard();

        if ($guard !== null) {
            return $guard;
        }

        $id        = $request->paramInt('id');
        $education = $this->education->find($id);

        if ($education === null) {
            return $this->failure('Formation introuvable.', '/admin/formations');
        }

        if (!$this->isCsrfValid($request)) {
            return $this->failure('Session expirée. Merci de renvoyer le formulaire.', '/admin/formations');
        }

        $result = $this->education->save($id, $request->allPost());

        if (!$result['success']) {
            return $this->formView($request, $education, $result['errors'], $request->allPost());
        }

        return $this->success('La formation a bien été mise à jour.', '/admin/formations');
    }

    /**
     * Affiche la page de confirmation avant suppression.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function confirm(Request $request): ResponseInterface
    {
        $guard = $this->guard();

        if ($guard !== null) {
            return $guard;
        }

        $education = $this->education->find($request->paramInt('id'));

        if ($education === null) {
            return $this->failure('Formation introuvable.', '/admin/formations');
        }

        return $this->renderAdmin('admin/education/confirm', [
            'title'       => 'Supprimer une formation',
            'currentPath' => $request->getPath(),
            'education'   => $education,
        ]);
    }

    /**
     * Supprime définitivement une formation.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function destroy(Request $request): ResponseInterface
    {
        $guard = $this->guard();

        if ($guard !== null) {
            return $guard;
        }

        if (!$this->isCsrfValid($request)) {
            return $this->failure('Session expirée. Merci de réessayer.', '/admin/formations');
        }

        if (!$this->education->delete($request->paramInt('id'))) {
            return $this->failure('La suppression a échoué (élément introuvable).', '/admin/formations');
        }

        return $this->success('La formation a bien été supprimée.', '/admin/formations');
    }

    /**
     * Prépare et rend le formulaire de formation.
     *
     * @param Request               $request   Requête entrante.
     * @param Education|null        $education Formation éditée (null en création).
     * @param array<string, string> $errors    Erreurs de validation.
     * @param array<string, mixed>  $values    Valeurs saisies.
     *
     * @return ResponseInterface
     */
    private function formView(Request $request, ?Education $education, array $errors, array $values): ResponseInterface
    {
        $defaults = $education !== null ? [
            'diplome'       => $education->getDiplome(),
            'etablissement' => $education->getEtablissement(),
            'localisation'  => $education->getLocalisation(),
            'date_debut'    => $education->getDateDebut(),
            'date_fin'      => $education->getDateFin(),
            'en_cours'      => $education->isEnCours() ? '1' : '',
            'niveau'        => $education->getNiveau(),
            'description'   => implode("\n", $education->getDescription()),
            'icon'          => $education->getIcon(),
        ] : [
            'diplome'       => '',
            'etablissement' => '',
            'localisation'  => '',
            'date_debut'    => '',
            'date_fin'      => '',
            'en_cours'      => '',
            'niveau'        => '',
            'description'   => '',
            'icon'          => '',
        ];

        // Sélection des catégories : priorité à la saisie rejouée après une
        // erreur de validation, sinon aux associations déjà enregistrées.
        if (isset($values['categorie_ids'])) {
            $selected = array_map('intval', (array) $values['categorie_ids']);
        } elseif ($education !== null && $education->getId() !== null) {
            $selected = $this->education->selectedCategoryIds($education->getId());
        } else {
            $selected = [];
        }

        return $this->renderAdmin('admin/education/form', [
            'title'              => $education === null ? 'Nouvelle formation' : 'Modifier une formation',
            'currentPath'        => $request->getPath(),
            'education'          => $education,
            'errors'             => $errors,
            'values'             => array_merge($defaults, $values),
            'niveaux'            => Education::NIVEAUX,
            'categories'         => $this->categories->tree('formation'),
            'selectedCategories' => $selected,
        ]);
    }
}
