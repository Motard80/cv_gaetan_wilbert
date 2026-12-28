<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AdminProjectController.php
 *  Rôle     : Contrôleur d'administration des projets.
 *  Couche   : Controllers
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Liste, création, modification et suppression des projets, avec recherche et
 *  tri. Le module suit le même cycle de vie que les autres sections éditoriales
 *  (compétences, expériences, formations) : garde d'authentification, contrôle
 *  CSRF et messages flash identiques.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ResponseInterface;
use App\Core\AbstractAdminController;
use App\Core\Request;
use App\Core\View;
use App\Models\Project;
use App\Services\AuthService;
use App\Services\ProjectService;

/**
 * Gère le cycle de vie des projets.
 */
final class AdminProjectController extends AbstractAdminController
{
    /**
     * @param View           $view     Moteur de rendu.
     * @param AuthService    $auth     Service d'authentification.
     * @param ProjectService $projects Service des projets.
     */
    public function __construct(
        View $view,
        AuthService $auth,
        private readonly ProjectService $projects,
    ) {
        parent::__construct($view, $auth);
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'admin-projects';
    }

    /**
     * Liste les projets selon les critères de recherche.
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

        $criteria = $this->criteria($request, ['q', 'sort', 'dir']);

        return $this->renderAdmin('admin/projects/index', [
            'title'       => 'Projets',
            'currentPath' => $request->getPath(),
            'projects'    => $this->projects->list($criteria),
            'filters'     => $criteria,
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

        $project = $this->projects->find($request->paramInt('id'));

        if ($project === null) {
            return $this->failure('Projet introuvable.', '/admin/projets');
        }

        return $this->formView($request, $project, [], []);
    }

    /**
     * Enregistre un nouveau projet.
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
            return $this->failure('Session expirée. Merci de renvoyer le formulaire.', '/admin/projets');
        }

        $result = $this->projects->save(null, $request->allPost());

        if (!$result['success']) {
            return $this->formView($request, null, $result['errors'], $request->allPost());
        }

        return $this->success('Le projet a bien été ajouté.', '/admin/projets');
    }

    /**
     * Met à jour un projet existant.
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

        $id      = $request->paramInt('id');
        $project = $this->projects->find($id);

        if ($project === null) {
            return $this->failure('Projet introuvable.', '/admin/projets');
        }

        if (!$this->isCsrfValid($request)) {
            return $this->failure('Session expirée. Merci de renvoyer le formulaire.', '/admin/projets');
        }

        $result = $this->projects->save($id, $request->allPost());

        if (!$result['success']) {
            return $this->formView($request, $project, $result['errors'], $request->allPost());
        }

        return $this->success('Le projet a bien été mis à jour.', '/admin/projets');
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

        $project = $this->projects->find($request->paramInt('id'));

        if ($project === null) {
            return $this->failure('Projet introuvable.', '/admin/projets');
        }

        return $this->renderAdmin('admin/projects/confirm', [
            'title'       => 'Supprimer un projet',
            'currentPath' => $request->getPath(),
            'project'     => $project,
        ]);
    }

    /**
     * Supprime définitivement un projet.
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
            return $this->failure('Session expirée. Merci de réessayer.', '/admin/projets');
        }

        if (!$this->projects->delete($request->paramInt('id'))) {
            return $this->failure('La suppression a échoué (élément introuvable).', '/admin/projets');
        }

        return $this->success('Le projet a bien été supprimé.', '/admin/projets');
    }

    /**
     * Prépare et rend le formulaire de projet.
     *
     * @param Request                $request Requête entrante.
     * @param Project|null           $project Projet édité (null en création).
     * @param array<string, string>  $errors  Erreurs de validation.
     * @param array<string, mixed>   $values  Valeurs saisies.
     *
     * @return ResponseInterface
     */
    private function formView(Request $request, ?Project $project, array $errors, array $values): ResponseInterface
    {
        $defaults = $project !== null ? [
            'nom'          => $project->getNom(),
            'description'  => $project->getDescription(),
            'technologies' => implode("\n", $project->getTechnologies()),
            'lien'         => $project->getLien(),
        ] : [
            'nom'          => '',
            'description'  => '',
            'technologies' => '',
            'lien'         => '',
        ];

        return $this->renderAdmin('admin/projects/form', [
            'title'       => $project === null ? 'Nouveau projet' : 'Modifier un projet',
            'currentPath' => $request->getPath(),
            'project'     => $project,
            'errors'      => $errors,
            'values'      => array_merge($defaults, $values),
        ]);
    }
}
