<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : JsonResponse.php
 *  Rôle     : Réponse HTTP au format JSON.
 *  Couche   : Http
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Http;

/**
 * Réponse HTTP sérialisant un tableau en JSON.
 */
final class JsonResponse extends AbstractResponse
{
    /**
     * @param array<string, mixed> $data       Données à sérialiser.
     * @param int                  $statusCode Code de statut HTTP.
     */
    public function __construct(array $data, int $statusCode = 200)
    {
        $json = json_encode(
            $data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        parent::__construct($statusCode, $json === false ? '{}' : $json);

        $this->headers['Content-Type'] = 'application/json; charset=UTF-8';
    }
}
