<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : RedirectResponse.php
 *  Rôle     : Réponse HTTP de redirection.
 *  Couche   : Http
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Http;

/**
 * Réponse HTTP redirigeant le visiteur vers une autre URL.
 *
 * Le statut 303 (See Other) est utilisé après un POST afin d'appliquer le
 * patron « POST/Redirect/GET » et d'éviter la re-soumission du formulaire.
 */
final class RedirectResponse extends AbstractResponse
{
    /**
     * @param string $url        URL de destination.
     * @param int    $statusCode Code de statut HTTP (303 par défaut).
     */
    public function __construct(string $url, int $statusCode = 303)
    {
        parent::__construct($statusCode);

        $this->headers['Location'] = $url;
    }
}
