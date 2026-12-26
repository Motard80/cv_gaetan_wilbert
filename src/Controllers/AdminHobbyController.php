<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AdminHobbyController.php
 *  Rôle     : Contrôleur d'administration des loisirs.
 *  Couche   : Controllers
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Liste, création, modification et suppression des centres d'intérêt, avec
 *  recherche, filtrage (catégorie, sous-catégorie) et tri.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ResponseInterface;
use App\Core\AbstractAdminController;
use App\Core\Request;
use App\Core\View;
use App\Models\Hobby;
use App\Services\AuthService;
use App\Services\CategoryService;
use App\Services\HobbyService;

/**
 * Gère le cycle de vie des loisirs.
 */
final class AdminHobbyController extends AbstractAdminController
{
    /**
     * @param View            $view       Moteur de rendu.
     * @param AuthService     $auth       Service d'authentification.
     * @param HobbyService    $hobbies    Service des loisirs.
     * @param CategoryService $categories Service des catégories.
     */
    public function __construct(
        View $view,
        AuthService $auth,
        private readonly HobbyService $hobbies,
        private readonly CategoryService $categories,
    ) {
        parent::__construct($view, $auth);
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'admin-hobbies';
    }

    /**
     * Liste les loisirs selon les critères de recherche.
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

        $criteria = $this->criteria($request, ['q', 'categorie_id', 'sous_categorie_id', 'sort', 'dir']);

        return $this->renderAdmin('admin/hobbies/index', [
            'title'         => 'Loisirs',
            'currentPath'   => $request->getPath(),
            'hobbies'       => $this->hobbies->list($criteria),
            'filters'       => $criteria,
            'categories'    => $this->categories->roots('loisir'),
            'subCategories' => $this->categories->byType('loisir'),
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

        $hobby = $this->hobbies->find($request->paramInt('id'));

        if ($hobby === null) {
            return $this->failure('Loisir introuvable.', '/admin/loisirs');
        }

        return $this->formView($request, $hobby, [], []);
    }

    /**
     * Enregistre un nouveau loisir.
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
            return $this->failure('Session expirée. Merci de renvoyer le formulaire.', '/admin/loisirs');
        }

        $result = $this->hobbies->save(null, $request->allPost());

        if (!$result['success']) {
            return $this->formView($request, null, $result['errors'], $request->allPost());
        }

        return $this->success('Le loisir a bien été ajouté.', '/admin/loisirs');
    }

    /**
     * Met à jour un loisir existant.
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

        $id    = $request->paramInt('id');
        $hobby = $this->hobbies->find($id);

        if ($hobby === null) {
            return $this->failure('Loisir introuvable.', '/admin/loisirs');
        }

        if (!$this->isCsrfValid($request)) {
            return $this->failure('Session expirée. Merci de renvoyer le formulaire.', '/admin/loisirs');
        }

        $result = $this->hobbies->save($id, $request->allPost());

        if (!$result['success']) {
            return $this->formView($request, $hobby, $result['errors'], $request->allPost());
        }

        return $this->success('Le loisir a bien été mis à jour.', '/admin/loisirs');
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

        $hobby = $this->hobbies->find($request->paramInt('id'));

        if ($hobby === null) {
            return $this->failure('Loisir introuvable.', '/admin/loisirs');
        }

        return $this->renderAdmin('admin/hobbies/confirm', [
            'title'       => 'Supprimer un loisir',
            'currentPath' => $request->getPath(),
            'hobby'       => $hobby,
        ]);
    }

    /**
     * Supprime définitivement un loisir.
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
            return $this->failure('Session expirée. Merci de réessayer.', '/admin/loisirs');
        }

        if (!$this->hobbies->delete($request->paramInt('id'))) {
            return $this->failure('La suppression a échoué (élément introuvable).', '/admin/loisirs');
        }

        return $this->success('Le loisir a bien été supprimé.', '/admin/loisirs');
    }

    /**
     * Prépare et rend le formulaire de loisir.
     *
     * @param Request              $request Requête entrante.
     * @param Hobby|null           $hobby   Loisir édité (null en création).
     * @param array<string, string> $errors Erreurs de validation.
     * @param array<string, mixed> $values  Valeurs saisies.
     *
     * @return ResponseInterface
     */
    private function formView(Request $request, ?Hobby $hobby, array $errors, array $values): ResponseInterface
    {
        $defaults = $hobby !== null ? [
            'nom'               => $hobby->getNom(),
            'description'       => $hobby->getDescription(),
            'categorie_id'      => (string) $hobby->getCategorieId(),
            'sous_categorie_id' => $hobby->getSousCategorieId() !== null ? (string) $hobby->getSousCategorieId() : '',
        ] : [
            'nom'               => '',
            'description'       => '',
            'categorie_id'      => '',
            'sous_categorie_id' => '',
        ];

        return $this->renderAdmin('admin/hobbies/form', [
            'title'         => $hobby === null ? 'Nouveau loisir' : 'Modifier un loisir',
            'currentPath'   => $request->getPath(),
            'hobby'         => $hobby,
            'errors'        => $errors,
            'values'        => array_merge($defaults, $values),
            'categories'    => $this->categories->roots('loisir'),
            'subCategories' => $this->categories->byType('loisir'),
        ]);
    }
}
