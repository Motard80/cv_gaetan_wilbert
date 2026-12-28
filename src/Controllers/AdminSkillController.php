<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AdminSkillController.php
 *  Rôle     : Contrôleur d'administration des compétences.
 *  Couche   : Controllers
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Liste, création, modification et suppression des compétences, avec
 *  recherche, filtrage (catégorie, sous-catégorie, niveau) et tri. Toute
 *  modification est protégée par un jeton CSRF et une confirmation explicite.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ResponseInterface;
use App\Core\AbstractAdminController;
use App\Core\Request;
use App\Core\View;
use App\Models\Skill;
use App\Services\AuthService;
use App\Services\CategoryService;
use App\Services\SkillService;

/**
 * Gère le cycle de vie des compétences.
 */
final class AdminSkillController extends AbstractAdminController
{
    /**
     * @param View            $view       Moteur de rendu.
     * @param AuthService     $auth       Service d'authentification.
     * @param SkillService    $skills     Service des compétences.
     * @param CategoryService $categories Service des catégories.
     */
    public function __construct(
        View $view,
        AuthService $auth,
        private readonly SkillService $skills,
        private readonly CategoryService $categories,
    ) {
        parent::__construct($view, $auth);
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'admin-skills';
    }

    /**
     * Liste les compétences selon les critères de recherche.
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

        $criteria = $this->criteria($request, ['q', 'categorie_id', 'sous_categorie_id', 'niveau', 'sort', 'dir']);

        // Le réordonnancement n'a de sens que sur la liste complète présentée
        // dans son ordre naturel : aucun filtre/recherche, tri croissant par
        // position. Dans ce contexte seulement, « première » et « dernière »
        // compétence sont sans ambiguïté et les boutons monter/descendre sont
        // proposés.
        $noFilter       = empty($criteria['q'])
            && empty($criteria['categorie_id'])
            && empty($criteria['sous_categorie_id'])
            && empty($criteria['niveau']);
        $positionOrder  = !isset($criteria['sort']) || $criteria['sort'] === 'position';
        $ascending      = !isset($criteria['dir']) || strtolower((string) $criteria['dir']) === 'asc';
        $reorderEnabled = $noFilter && $positionOrder && $ascending;

        return $this->renderAdmin('admin/skills/index', [
            'title'          => 'Compétences',
            'currentPath'    => $request->getPath(),
            'skills'         => $this->skills->list($criteria),
            'filters'        => $criteria,
            'categories'     => $this->categories->roots('competence'),
            'subCategories'  => $this->categories->byType('competence'),
            'niveaux'        => Skill::NIVEAUX,
            'reorderEnabled' => $reorderEnabled,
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

        $skill = $this->skills->find($request->paramInt('id'));

        if ($skill === null) {
            return $this->failure('Compétence introuvable.', '/admin/competences');
        }

        return $this->formView($request, $skill, [], []);
    }

    /**
     * Enregistre une nouvelle compétence.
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
            return $this->failure('Session expirée. Merci de renvoyer le formulaire.', '/admin/competences');
        }

        $result = $this->skills->save(null, $request->allPost());

        if (!$result['success']) {
            return $this->formView($request, null, $result['errors'], $request->allPost());
        }

        return $this->success('La compétence a bien été ajoutée.', '/admin/competences');
    }

    /**
     * Met à jour une compétence existante.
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
        $skill = $this->skills->find($id);

        if ($skill === null) {
            return $this->failure('Compétence introuvable.', '/admin/competences');
        }

        if (!$this->isCsrfValid($request)) {
            return $this->failure('Session expirée. Merci de renvoyer le formulaire.', '/admin/competences');
        }

        $result = $this->skills->save($id, $request->allPost());

        if (!$result['success']) {
            return $this->formView($request, $skill, $result['errors'], $request->allPost());
        }

        return $this->success('La compétence a bien été mise à jour.', '/admin/competences');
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

        $skill = $this->skills->find($request->paramInt('id'));

        if ($skill === null) {
            return $this->failure('Compétence introuvable.', '/admin/competences');
        }

        return $this->renderAdmin('admin/skills/confirm', [
            'title'       => 'Supprimer une compétence',
            'currentPath' => $request->getPath(),
            'skill'       => $skill,
        ]);
    }

    /**
     * Supprime définitivement une compétence.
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
            return $this->failure('Session expirée. Merci de réessayer.', '/admin/competences');
        }

        $id = $request->paramInt('id');

        if (!$this->skills->delete($id)) {
            return $this->failure('La suppression a échoué (élément introuvable).', '/admin/competences');
        }

        return $this->success('La compétence a bien été supprimée.', '/admin/competences');
    }

    /**
     * Remonte une compétence d'un rang dans l'ordre d'affichage.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function moveUp(Request $request): ResponseInterface
    {
        return $this->move($request, 'up');
    }

    /**
     * Descend une compétence d'un rang dans l'ordre d'affichage.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function moveDown(Request $request): ResponseInterface
    {
        return $this->move($request, 'down');
    }

    /**
     * Déplace une compétence et retourne le résultat au format JSON.
     *
     * Réponse JSON (appel AJAX) : le corps indique le succès, l'identifiant
     * déplacé et un message destiné au retour visuel. Aux extrémités, aucun
     * déplacement n'a lieu et un statut 422 est renvoyé.
     *
     * @param Request $request   Requête entrante.
     * @param string  $direction Sens du déplacement (« up » ou « down »).
     *
     * @return ResponseInterface
     */
    private function move(Request $request, string $direction): ResponseInterface
    {
        $guard = $this->guard();

        if ($guard !== null) {
            return $guard;
        }

        if (!$this->isCsrfValid($request)) {
            return $this->json([
                'success' => false,
                'message' => 'Session expirée. Merci de recharger la page.',
            ], 403);
        }

        $id    = $request->paramInt('id');
        $up    = $direction === 'up';
        $moved = $up ? $this->skills->moveUp($id) : $this->skills->moveDown($id);

        if (!$moved) {
            return $this->json([
                'success' => false,
                'id'      => $id,
                'message' => $up
                    ? 'Cette compétence est déjà en première position.'
                    : 'Cette compétence est déjà en dernière position.',
            ], 422);
        }

        return $this->json([
            'success'   => true,
            'id'        => $id,
            'direction' => $direction,
            'message'   => $up
                ? 'Compétence déplacée vers le haut.'
                : 'Compétence déplacée vers le bas.',
        ]);
    }

    /**
     * Prépare et rend le formulaire de compétence.
     *
     * @param Request              $request Requête entrante.
     * @param Skill|null           $skill   Compétence éditée (null en création).
     * @param array<string, string> $errors Erreurs de validation.
     * @param array<string, mixed> $values  Valeurs saisies.
     *
     * @return ResponseInterface
     */
    private function formView(Request $request, ?Skill $skill, array $errors, array $values): ResponseInterface
    {
        $defaults = $skill !== null ? [
            'nom'               => $skill->getNom(),
            'niveau'            => (string) $skill->getNiveau(),
            'info'              => $skill->getInfo(),
            'categorie_id'      => (string) $skill->getCategorieId(),
            'sous_categorie_id' => $skill->getSousCategorieId() !== null ? (string) $skill->getSousCategorieId() : '',
        ] : [
            'nom'               => '',
            'niveau'            => '3',
            'info'              => '',
            'categorie_id'      => '',
            'sous_categorie_id' => '',
        ];

        return $this->renderAdmin('admin/skills/form', [
            'title'         => $skill === null ? 'Nouvelle compétence' : 'Modifier une compétence',
            'currentPath'   => $request->getPath(),
            'skill'         => $skill,
            'errors'        => $errors,
            'values'        => array_merge($defaults, $values),
            'categories'    => $this->categories->roots('competence'),
            'subCategories' => $this->categories->byType('competence'),
            'niveaux'       => Skill::NIVEAUX,
        ]);
    }
}
