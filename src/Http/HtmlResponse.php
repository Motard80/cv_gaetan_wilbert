<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : HtmlResponse.php
 *  Rôle     : Réponse HTTP au format HTML.
 *  Couche   : Http
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Http;

/**
 * Réponse HTTP servant une page HTML.
 */
final class HtmlResponse extends AbstractResponse
{
    /**
     * @param string $html       Corps HTML de la réponse.
     * @param int    $statusCode Code de statut HTTP.
     */
    public function __construct(string $html, int $statusCode = 200)
    {
        parent::__construct($statusCode, $html);

        $this->headers['Content-Type'] = 'text/html; charset=UTF-8';
    }
}
