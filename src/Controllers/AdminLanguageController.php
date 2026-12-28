<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AdminLanguageController.php
 *  Rôle     : Contrôleur d'administration des langues.
 *  Couche   : Controllers
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Liste, création, modification et suppression des langues. Le module suit le
 *  même cycle de vie que les autres sections éditoriales : garde
 *  d'authentification, contrôle CSRF et messages flash identiques.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ResponseInterface;
use App\Core\AbstractAdminController;
use App\Core\Request;
use App\Core\View;
use App\Models\Language;
use App\Services\AuthService;
use App\Services\LanguageService;

/**
 * Gère le cycle de vie des langues.
 */
final class AdminLanguageController extends AbstractAdminController
{
    /**
     * @param View            $view      Moteur de rendu.
     * @param AuthService     $auth      Service d'authentification.
     * @param LanguageService $languages Service des langues.
     */
    public function __construct(
        View $view,
        AuthService $auth,
        private readonly LanguageService $languages,
    ) {
        parent::__construct($view, $auth);
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'admin-languages';
    }

    /**
     * Liste les langues selon les critères de recherche.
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

        return $this->renderAdmin('admin/languages/index', [
            'title'       => 'Langues',
            'currentPath' => $request->getPath(),
            'languages'   => $this->languages->list($criteria),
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

        $language = $this->languages->find($request->paramInt('id'));

        if ($language === null) {
            return $this->failure('Langue introuvable.', '/admin/langues');
        }

        return $this->formView($request, $language, [], []);
    }

    /**
     * Enregistre une nouvelle langue.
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
            return $this->failure('Session expirée. Merci de renvoyer le formulaire.', '/admin/langues');
        }

        $result = $this->languages->save(null, $request->allPost());

        if (!$result['success']) {
            return $this->formView($request, null, $result['errors'], $request->allPost());
        }

        return $this->success('La langue a bien été ajoutée.', '/admin/langues');
    }

    /**
     * Met à jour une langue existante.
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
        $language = $this->languages->find($id);

        if ($language === null) {
            return $this->failure('Langue introuvable.', '/admin/langues');
        }

        if (!$this->isCsrfValid($request)) {
            return $this->failure('Session expirée. Merci de renvoyer le formulaire.', '/admin/langues');
        }

        $result = $this->languages->save($id, $request->allPost());

        if (!$result['success']) {
            return $this->formView($request, $language, $result['errors'], $request->allPost());
        }

        return $this->success('La langue a bien été mise à jour.', '/admin/langues');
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

        $language = $this->languages->find($request->paramInt('id'));

        if ($language === null) {
            return $this->failure('Langue introuvable.', '/admin/langues');
        }

        return $this->renderAdmin('admin/languages/confirm', [
            'title'       => 'Supprimer une langue',
            'currentPath' => $request->getPath(),
            'language'    => $language,
        ]);
    }

    /**
     * Supprime définitivement une langue.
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
            return $this->failure('Session expirée. Merci de réessayer.', '/admin/langues');
        }

        if (!$this->languages->delete($request->paramInt('id'))) {
            return $this->failure('La suppression a échoué (élément introuvable).', '/admin/langues');
        }

        return $this->success('La langue a bien été supprimée.', '/admin/langues');
    }

    /**
     * Prépare et rend le formulaire de langue.
     *
     * @param Request               $request  Requête entrante.
     * @param Language|null         $language Langue éditée (null en création).
     * @param array<string, string> $errors   Erreurs de validation.
     * @param array<string, mixed>  $values   Valeurs saisies.
     *
     * @return ResponseInterface
     */
    private function formView(Request $request, ?Language $language, array $errors, array $values): ResponseInterface
    {
        $defaults = $language !== null ? [
            'nom'    => $language->getNom(),
            'niveau' => $language->getNiveau(),
        ] : [
            'nom'    => '',
            'niveau' => '',
        ];

        return $this->renderAdmin('admin/languages/form', [
            'title'       => $language === null ? 'Nouvelle langue' : 'Modifier une langue',
            'currentPath' => $request->getPath(),
            'language'    => $language,
            'errors'      => $errors,
            'values'      => array_merge($defaults, $values),
        ]);
    }
}
