<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AbstractAdminController.php
 *  Rôle     : Base commune aux contrôleurs de l'interface d'administration.
 *  Couche   : Controllers
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Cette base centralise les exigences transverses de sécurité :
 *    - contrôle d'accès : toute action (hormis la connexion) exige une session
 *      authentifiée ;
 *    - changement de mot de passe imposé le cas échéant ;
 *    - vérification du jeton CSRF pour toute requête modifiant des données ;
 *    - préparation des données communes aux vues d'administration.
 */

declare(strict_types=1);

namespace App\Core;

use App\Contracts\ResponseInterface;
use App\Http\HtmlResponse;
use App\Services\AuthService;
use App\Utils\Csrf;
use App\Utils\Flash;

/**
 * Fournit le garde d'authentification, le contrôle CSRF et le rendu admin.
 */
abstract class AbstractAdminController extends AbstractController
{
    /**
     * Clé de session du message de succès.
     *
     * @var string
     */
    protected const FLASH_SUCCESS = 'admin_success';

    /**
     * Clé de session du message d'erreur.
     *
     * @var string
     */
    protected const FLASH_ERROR = 'admin_error';

    /**
     * @param View        $view Moteur de rendu.
     * @param AuthService $auth Service d'authentification.
     */
    public function __construct(
        View $view,
        protected readonly AuthService $auth,
    ) {
        parent::__construct($view);
    }

    /**
     * Vérifie l'accès : session authentifiée et mot de passe à jour.
     *
     * @return ResponseInterface|null Réponse de redirection si l'accès est refusé, null sinon.
     */
    protected function guard(): ?ResponseInterface
    {
        if (!$this->auth->isAuthenticated()) {
            Flash::set(self::FLASH_ERROR, 'Veuillez vous authentifier pour accéder à l’administration.');

            return $this->redirect('/admin/login');
        }

        if ($this->auth->mustChangePassword()) {
            Flash::set(self::FLASH_ERROR, 'Vous devez définir un nouveau mot de passe avant de continuer.');

            return $this->redirect('/admin/password');
        }

        return null;
    }

    /**
     * Vérifie le jeton CSRF d'une requête de modification.
     *
     * @param Request $request Requête entrante.
     *
     * @return bool Vrai si le jeton est valide.
     */
    protected function isCsrfValid(Request $request): bool
    {
        return Csrf::check((string) $request->post('_csrf', ''));
    }

    /**
     * Rend une vue d'administration dans le layout dédié.
     *
     * @param string               $template Vue à rendre.
     * @param array<string, mixed> $data     Données de la vue.
     *
     * @return HtmlResponse
     */
    protected function renderAdmin(string $template, array $data = []): HtmlResponse
    {
        $admin = $this->auth->current();

        $data['csrfToken']    = Csrf::token();
        $data['admin']        = $admin;
        $data['flashSuccess'] = Flash::get(self::FLASH_SUCCESS);
        $data['flashError']   = Flash::get(self::FLASH_ERROR);

        return $this->render($template, $data, 'layouts/admin');
    }

    /**
     * Enregistre un message de succès puis redirige.
     *
     * @param string $message Message à afficher.
     * @param string $url     URL de destination.
     *
     * @return ResponseInterface
     */
    protected function success(string $message, string $url): ResponseInterface
    {
        Flash::set(self::FLASH_SUCCESS, $message);

        return $this->redirect($url);
    }

    /**
     * Enregistre un message d'erreur puis redirige.
     *
     * @param string $message Message à afficher.
     * @param string $url     URL de destination.
     *
     * @return ResponseInterface
     */
    protected function failure(string $message, string $url): ResponseInterface
    {
        Flash::set(self::FLASH_ERROR, $message);

        return $this->redirect($url);
    }

    /**
     * Lit les critères de recherche/filtrage/tri depuis la chaîne de requête.
     *
     * @param Request               $request Requête entrante.
     * @param array<int, string>    $keys    Clés autorisées.
     *
     * @return array<string, mixed>
     */
    protected function criteria(Request $request, array $keys): array
    {
        $criteria = [];

        foreach ($keys as $key) {
            $value = $request->query($key);

            if ($value !== null && $value !== '') {
                $criteria[$key] = $value;
            }
        }

        return $criteria;
    }
}
