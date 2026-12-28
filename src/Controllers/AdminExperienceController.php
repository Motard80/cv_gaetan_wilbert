<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AdminExperienceController.php
 *  Rôle     : Contrôleur d'administration des expériences professionnelles.
 *  Couche   : Controllers
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Liste, création, modification et suppression des expériences, avec
 *  recherche, filtrage (« en cours ») et tri par date. La case « en cours »
 *  désactive la date de fin côté interface ; la cohérence est également
 *  contrôlée côté serveur.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ResponseInterface;
use App\Core\AbstractAdminController;
use App\Core\Request;
use App\Core\View;
use App\Models\Experience;
use App\Services\AuthService;
use App\Services\ExperienceService;

/**
 * Gère le cycle de vie des expériences professionnelles.
 */
final class AdminExperienceController extends AbstractAdminController
{
    /**
     * @param View              $view        Moteur de rendu.
     * @param AuthService       $auth        Service d'authentification.
     * @param ExperienceService $experiences Service des expériences.
     */
    public function __construct(
        View $view,
        AuthService $auth,
        private readonly ExperienceService $experiences,
    ) {
        parent::__construct($view, $auth);
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'admin-experiences';
    }

    /**
     * Liste les expériences selon les critères de recherche.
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

        $criteria = $this->criteria($request, ['q', 'en_cours', 'sort', 'dir']);

        return $this->renderAdmin('admin/experiences/index', [
            'title'       => 'Expériences professionnelles',
            'currentPath' => $request->getPath(),
            'experiences' => $this->experiences->list($criteria),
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

        $experience = $this->experiences->find($request->paramInt('id'));

        if ($experience === null) {
            return $this->failure('Expérience introuvable.', '/admin/experiences');
        }

        return $this->formView($request, $experience, [], []);
    }

    /**
     * Enregistre une nouvelle expérience.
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
            return $this->failure('Session expirée. Merci de renvoyer le formulaire.', '/admin/experiences');
        }

        $result = $this->experiences->save(null, $request->allPost());

        if (!$result['success']) {
            return $this->formView($request, null, $result['errors'], $request->allPost());
        }

        return $this->success('L’expérience a bien été ajoutée.', '/admin/experiences');
    }

    /**
     * Met à jour une expérience existante.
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

        $id         = $request->paramInt('id');
        $experience = $this->experiences->find($id);

        if ($experience === null) {
            return $this->failure('Expérience introuvable.', '/admin/experiences');
        }

        if (!$this->isCsrfValid($request)) {
            return $this->failure('Session expirée. Merci de renvoyer le formulaire.', '/admin/experiences');
        }

        $result = $this->experiences->save($id, $request->allPost());

        if (!$result['success']) {
            return $this->formView($request, $experience, $result['errors'], $request->allPost());
        }

        return $this->success('L’expérience a bien été mise à jour.', '/admin/experiences');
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

        $experience = $this->experiences->find($request->paramInt('id'));

        if ($experience === null) {
            return $this->failure('Expérience introuvable.', '/admin/experiences');
        }

        return $this->renderAdmin('admin/experiences/confirm', [
            'title'       => 'Supprimer une expérience',
            'currentPath' => $request->getPath(),
            'experience'  => $experience,
        ]);
    }

    /**
     * Supprime définitivement une expérience.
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
            return $this->failure('Session expirée. Merci de réessayer.', '/admin/experiences');
        }

        if (!$this->experiences->delete($request->paramInt('id'))) {
            return $this->failure('La suppression a échoué (élément introuvable).', '/admin/experiences');
        }

        return $this->success('L’expérience a bien été supprimée.', '/admin/experiences');
    }

    /**
     * Prépare et rend le formulaire d'expérience.
     *
     * @param Request              $request    Requête entrante.
     * @param Experience|null      $experience Expérience éditée (null en création).
     * @param array<string, string> $errors    Erreurs de validation.
     * @param array<string, mixed> $values     Valeurs saisies.
     *
     * @return ResponseInterface
     */
    private function formView(Request $request, ?Experience $experience, array $errors, array $values): ResponseInterface
    {
        $defaults = $experience !== null ? [
            'poste'        => $experience->getPoste(),
            'entreprise'   => $experience->getEntreprise(),
            'localisation' => $experience->getLocalisation(),
            'description'  => $experience->getDescription(),
            'date_debut'   => $experience->getDateDebut(),
            'date_fin'     => (string) $experience->getDateFin(),
            'en_cours'     => $experience->isEnCours() ? '1' : '',
            'icon'         => $experience->getIcon(),
        ] : [
            'poste'        => '',
            'entreprise'   => '',
            'localisation' => '',
            'description'  => '',
            'date_debut'   => '',
            'date_fin'     => '',
            'en_cours'     => '',
            'icon'         => '',
        ];

        return $this->renderAdmin('admin/experiences/form', [
            'title'       => $experience === null ? 'Nouvelle expérience' : 'Modifier une expérience',
            'currentPath' => $request->getPath(),
            'experience'  => $experience,
            'errors'      => $errors,
            'values'      => array_merge($defaults, $values),
        ]);
    }
}
