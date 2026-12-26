<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AdminCategoryController.php
 *  Rôle     : Contrôleur d'administration des catégories et sous-catégories.
 *  Couche   : Controllers
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le classement est partagé entre les compétences et les loisirs. La
 *  suppression est refusée lorsqu'une catégorie est encore utilisée : la page
 *  de confirmation rappelle alors précisément les éléments concernés.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ResponseInterface;
use App\Core\AbstractAdminController;
use App\Core\Request;
use App\Core\View;
use App\Models\Category;
use App\Services\AuthService;
use App\Services\CategoryService;

/**
 * Gère le cycle de vie des catégories et sous-catégories.
 */
final class AdminCategoryController extends AbstractAdminController
{
    /**
     * @param View            $view       Moteur de rendu.
     * @param AuthService     $auth       Service d'authentification.
     * @param CategoryService $categories Service des catégories.
     */
    public function __construct(
        View $view,
        AuthService $auth,
        private readonly CategoryService $categories,
    ) {
        parent::__construct($view, $auth);
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'admin-categories';
    }

    /**
     * Liste les catégories des deux modules.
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

        return $this->renderAdmin('admin/categories/index', [
            'title'       => 'Catégories',
            'currentPath' => $request->getPath(),
            'competences' => $this->categories->tree('competence'),
            'loisirs'     => $this->categories->tree('loisir'),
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

        $category = $this->categories->find($request->paramInt('id'));

        if ($category === null) {
            return $this->failure('Catégorie introuvable.', '/admin/categories');
        }

        return $this->formView($request, $category, [], []);
    }

    /**
     * Enregistre une nouvelle catégorie.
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
            return $this->failure('Session expirée. Merci de renvoyer le formulaire.', '/admin/categories');
        }

        $result = $this->categories->save(null, $request->allPost());

        if (!$result['success']) {
            return $this->formView($request, null, $result['errors'], $request->allPost());
        }

        return $this->success('La catégorie a bien été ajoutée.', '/admin/categories');
    }

    /**
     * Met à jour une catégorie existante.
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

        $id       = $request->paramInt('id');
        $category = $this->categories->find($id);

        if ($category === null) {
            return $this->failure('Catégorie introuvable.', '/admin/categories');
        }

        if (!$this->isCsrfValid($request)) {
            return $this->failure('Session expirée. Merci de renvoyer le formulaire.', '/admin/categories');
        }

        $result = $this->categories->save($id, $request->allPost());

        if (!$result['success']) {
            return $this->formView($request, $category, $result['errors'], $request->allPost());
        }

        return $this->success('La catégorie a bien été mise à jour.', '/admin/categories');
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

        $category = $this->categories->find($request->paramInt('id'));

        if ($category === null) {
            return $this->failure('Catégorie introuvable.', '/admin/categories');
        }

        return $this->renderAdmin('admin/categories/confirm', [
            'title'       => 'Supprimer une catégorie',
            'currentPath' => $request->getPath(),
            'category'    => $category,
            'blockers'    => $this->categories->blockers($request->paramInt('id')),
        ]);
    }

    /**
     * Supprime définitivement une catégorie si elle est inutilisée.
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
            return $this->failure('Session expirée. Merci de réessayer.', '/admin/categories');
        }

        $result = $this->categories->delete($request->paramInt('id'));

        if (!$result['success']) {
            $detail = $result['blockers'] === [] ? '' : ' Éléments concernés : ' . implode(', ', $result['blockers']) . '.';

            return $this->failure((string) $result['errors']['id'] . $detail, '/admin/categories');
        }

        return $this->success('La catégorie a bien été supprimée.', '/admin/categories');
    }

    /**
     * Prépare et rend le formulaire de catégorie.
     *
     * @param Request              $request  Requête entrante.
     * @param Category|null        $category Catégorie éditée (null en création).
     * @param array<string, string> $errors   Erreurs de validation.
     * @param array<string, mixed> $values    Valeurs saisies.
     *
     * @return ResponseInterface
     */
    private function formView(Request $request, ?Category $category, array $errors, array $values): ResponseInterface
    {
        $defaults = $category !== null ? [
            'nom'       => $category->getNom(),
            'type'      => $category->getType(),
            'parent_id' => $category->getParentId() !== null ? (string) $category->getParentId() : '',
        ] : [
            'nom'       => '',
            'type'      => 'competence',
            'parent_id' => '',
        ];

        return $this->renderAdmin('admin/categories/form', [
            'title'         => $category === null ? 'Nouvelle catégorie' : 'Modifier une catégorie',
            'currentPath'   => $request->getPath(),
            'category'      => $category,
            'errors'        => $errors,
            'values'        => array_merge($defaults, $values),
            'types'         => CategoryService::TYPES,
            'competences'   => $this->categories->roots('competence'),
            'loisirs'       => $this->categories->roots('loisir'),
        ]);
    }
}
