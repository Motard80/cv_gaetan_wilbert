<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : ErrorController.php
 *  Rôle     : Contrôleur des pages d'erreur (404 et 500).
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
use App\Http\HtmlResponse;
use App\Utils\Config;
use App\Utils\Logger;

/**
 * Affiche des pages d'erreur propres et n'expose rien de technique en production.
 */
final class ErrorController extends AbstractController
{
    /**
     * @param View   $view   Moteur de rendu (transmis au parent).
     * @param Logger $logger Journal applicatif.
     */
    public function __construct(
        View $view,
        private readonly Logger $logger,
    ) {
        parent::__construct($view);
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'error';
    }

    /**
     * Affiche la page 404 (ressource introuvable).
     *
     * @param Request $request Requête entrante.
     *
     * @return ResponseInterface
     */
    public function notFound(Request $request): ResponseInterface
    {
        $html = $this->view->render('errors/404', [
            'title'       => 'Page introuvable',
            'description' => 'La page demandée n’existe pas.',
            'currentPath' => $request->getPath(),
            'appName'     => (string) Config::get('name', 'CV'),
        ]);

        return new HtmlResponse($html, 404);
    }

    /**
     * Affiche la page 500 (erreur interne).
     *
     * En mode debug, la trace complète de l'exception est affichée ; sinon,
     * seul un message générique est présenté.
     *
     * @param Request    $request   Requête entrante.
     * @param \Throwable $exception Exception à l'origine de l'erreur.
     *
     * @return ResponseInterface
     */
    public function serverError(Request $request, \Throwable $exception): ResponseInterface
    {
        $debug = (bool) Config::get('debug', false);

        $html = $this->view->render('errors/500', [
            'title'       => 'Erreur interne',
            'description' => 'Une erreur est survenue.',
            'currentPath' => $request->getPath(),
            'appName'     => (string) Config::get('name', 'CV'),
            'debug'       => $debug,
            // La trace n'est transmise à la vue qu'en mode debug.
            'exception'   => $debug ? $exception : null,
        ]);

        return new HtmlResponse($html, 500);
    }
}
