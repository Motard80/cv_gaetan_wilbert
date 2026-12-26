<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AdminIdentityController.php
 *  Rôle     : Contrôleur d'administration des informations d'identité.
 *  Couche   : Controllers
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Permet de modifier l'adresse postale, le numéro de téléphone et l'adresse
 *  e-mail (ainsi que le nom, l'intitulé et le résumé) sans intervention
 *  technique. Les modifications sont immédiatement répercutées sur le site
 *  public qui lit ces données dans la base.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ResponseInterface;
use App\Core\AbstractAdminController;
use App\Core\Request;
use App\Core\View;
use App\Services\AuthService;
use App\Services\IdentityService;

/**
 * Gère les informations d'identité du site.
 */
final class AdminIdentityController extends AbstractAdminController
{
    /**
     * @param View            $view     Moteur de rendu.
     * @param AuthService     $auth     Service d'authentification.
     * @param IdentityService $identity Service des informations d'identité.
     */
    public function __construct(
        View $view,
        AuthService $auth,
        private readonly IdentityService $identity,
    ) {
        parent::__construct($view, $auth);
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'admin-identity';
    }

    /**
     * Affiche le formulaire d'édition de l'identité.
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

        return $this->renderAdmin('admin/identity/edit', [
            'title'       => 'Informations d’identité',
            'currentPath' => $request->getPath(),
            'errors'      => [],
            'values'      => $this->identity->get()->toArray(),
        ]);
    }

    /**
     * Enregistre les informations d'identité.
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

        if (!$this->isCsrfValid($request)) {
            return $this->failure('Session expirée. Merci de renvoyer le formulaire.', '/admin/identite');
        }

        $result = $this->identity->save($request->allPost());

        if (!$result['success']) {
            return $this->renderAdmin('admin/identity/edit', [
                'title'       => 'Informations d’identité',
                'currentPath' => $request->getPath(),
                'errors'      => $result['errors'],
                'values'      => $request->allPost(),
            ]);
        }

        return $this->success('Les informations d’identité ont été mises à jour.', '/admin/identite');
    }
}
