<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : ContactController.php
 *  Rôle     : Contrôleur du formulaire de contact.
 *  Couche   : Controllers
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\ResponseInterface;
use App\Core\AbstractController;
use App\Core\Request;
use App\Core\View;
use App\Services\ContactService;
use App\Utils\Csrf;
use App\Utils\Flash;

/**
 * Affiche et traite le formulaire de contact.
 */
final class ContactController extends AbstractController
{
    /**
     * @param View           $view           Moteur de rendu (transmis au parent).
     * @param ContactService $contactService Service métier du contact.
     */
    public function __construct(
        View $view,
        private readonly ContactService $contactService,
    ) {
        parent::__construct($view);
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'contact';
    }

    /**
     * Affiche le formulaire de contact.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function index(Request $request): ResponseInterface
    {
        return $this->render('contact/index', [
            'title'       => 'Contact',
            'description' => 'Formulaire de contact.',
            'currentPath' => $request->getPath(),
            'csrfToken'   => Csrf::token(),
            'errors'      => [],
            'values'      => [],
            'success'     => Flash::get('contact_success'),
        ]);
    }

    /**
     * Traite la soumission du formulaire de contact.
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function store(Request $request): ResponseInterface
    {
        // 1) Vérification du jeton CSRF avant tout traitement.
        $token = (string) $request->post('_csrf', '');

        if (!Csrf::check($token)) {
            return $this->renderForm(
                $request,
                ['_csrf' => 'Votre session a expiré. Merci de renvoyer le formulaire.'],
                [],
            );
        }

        // 2) Délégation au service (validation + anti-spam + persistance).
        $result = $this->contactService->submit($request->allPost(), $request->getIp());

        if ($result['success']) {
            // Redirection (POST/Redirect/GET) avec message de confirmation.
            Flash::set('contact_success', 'Merci, votre message a bien été enregistré.');

            return $this->redirect('/contact');
        }

        // 3) Échec : réaffichage du formulaire avec erreurs et valeurs saisies.
        return $this->renderForm($request, $result['errors'], $result['values']);
    }

    /**
     * Réaffiche le formulaire avec ses erreurs et valeurs.
     *
     * @param Request              $request Requête entrante.
     * @param array<string, string> $errors  Erreurs de validation.
     * @param array<string, string> $values  Valeurs précédemment saisies.
     *
     * @return ResponseInterface
     */
    private function renderForm(Request $request, array $errors, array $values): ResponseInterface
    {
        return $this->render('contact/index', [
            'title'       => 'Contact',
            'description' => 'Formulaire de contact.',
            'currentPath' => $request->getPath(),
            'csrfToken'   => Csrf::token(),
            'errors'      => $errors,
            'values'      => $values,
            'success'     => null,
        ]);
    }
}
