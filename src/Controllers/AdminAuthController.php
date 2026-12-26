<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AdminAuthController.php
 *  Rôle     : Contrôleur d'authentification de l'administration.
 *  Couche   : Controllers
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Gère la connexion, la déconnexion et le changement de mot de passe (imposé
 *  à la première connexion). Toutes les soumissions sont protégées par un
 *  jeton CSRF.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ResponseInterface;
use App\Core\AbstractAdminController;
use App\Core\Request;
use App\Core\View;
use App\Services\AuthService;
use App\Utils\Csrf;

/**
 * Authentifie et déconnecte l'administrateur.
 */
final class AdminAuthController extends AbstractAdminController
{
    /**
     * @param View        $view Moteur de rendu.
     * @param AuthService $auth Service d'authentification.
     */
    public function __construct(View $view, AuthService $auth)
    {
        parent::__construct($view, $auth);
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'admin-auth';
    }

    /**
     * Affiche le formulaire de connexion.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function login(Request $request): ResponseInterface
    {
        // Un administrateur déjà connecté est redirigé vers le tableau de bord.
        if ($this->auth->isAuthenticated()) {
            return $this->redirect('/admin');
        }

        return $this->renderAdmin('admin/auth/login', [
            'title'       => 'Connexion',
            'currentPath' => $request->getPath(),
            'errors'      => [],
            'email'       => '',
        ]);
    }

    /**
     * Traite la soumission du formulaire de connexion.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function authenticate(Request $request): ResponseInterface
    {
        if (!Csrf::check((string) $request->post('_csrf', ''))) {
            return $this->renderAdmin('admin/auth/login', [
                'title'       => 'Connexion',
                'currentPath' => $request->getPath(),
                'errors'      => ['credentials' => 'Votre session a expiré. Merci de réessayer.'],
                'email'       => (string) $request->post('email', ''),
            ]);
        }

        $email    = (string) $request->post('email', '');
        $password = (string) $request->post('password', '');

        $result = $this->auth->attempt($email, $password);

        if (!$result['success']) {
            return $this->renderAdmin('admin/auth/login', [
                'title'       => 'Connexion',
                'currentPath' => $request->getPath(),
                'errors'      => $result['errors'],
                'email'       => $email,
            ]);
        }

        // Changement de mot de passe imposé le cas échéant.
        if ($this->auth->mustChangePassword()) {
            return $this->redirect('/admin/password');
        }

        return $this->redirect('/admin');
    }

    /**
     * Déconnecte l'administrateur.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function logout(Request $request): ResponseInterface
    {
        if (!Csrf::check((string) $request->post('_csrf', ''))) {
            return $this->redirect('/admin');
        }

        $this->auth->logout();
        \App\Utils\Flash::set(self::FLASH_SUCCESS, 'Vous êtes déconnecté.');

        return $this->redirect('/admin/login');
    }

    /**
     * Affiche le formulaire de changement de mot de passe.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function password(Request $request): ResponseInterface
    {
        if (!$this->auth->isAuthenticated()) {
            return $this->redirect('/admin/login');
        }

        return $this->renderAdmin('admin/auth/password', [
            'title'       => 'Changer le mot de passe',
            'currentPath' => $request->getPath(),
            'errors'      => [],
            'forced'      => $this->auth->mustChangePassword(),
        ]);
    }

    /**
     * Traite le changement de mot de passe.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function updatePassword(Request $request): ResponseInterface
    {
        if (!$this->auth->isAuthenticated()) {
            return $this->redirect('/admin/login');
        }

        if (!Csrf::check((string) $request->post('_csrf', ''))) {
            return $this->renderAdmin('admin/auth/password', [
                'title'       => 'Changer le mot de passe',
                'currentPath' => $request->getPath(),
                'errors'      => ['current' => 'Votre session a expiré. Merci de réessayer.'],
                'forced'      => $this->auth->mustChangePassword(),
            ]);
        }

        $result = $this->auth->changePassword(
            (string) $request->post('current_password', ''),
            (string) $request->post('new_password', ''),
            (string) $request->post('confirm_password', ''),
        );

        if (!$result['success']) {
            return $this->renderAdmin('admin/auth/password', [
                'title'       => 'Changer le mot de passe',
                'currentPath' => $request->getPath(),
                'errors'      => $result['errors'],
                'forced'      => true,
            ]);
        }

        return $this->success('Votre mot de passe a été mis à jour.', '/admin');
    }
}
