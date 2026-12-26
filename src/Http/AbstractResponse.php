<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AbstractResponse.php
 *  Rôle     : Base abstraite commune à toutes les réponses HTTP.
 *  Couche   : Http
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Http;

use App\Contracts\ResponseInterface;

/**
 * Implémentation de base d'une réponse HTTP.
 *
 * Les réponses concrètes (HTML, JSON, redirection) héritent de cette classe et
 * ne redéfinissent que ce qui les distingue (corps et en-têtes).
 */
abstract class AbstractResponse implements ResponseInterface
{
    /**
     * En-têtes HTTP de la réponse.
     *
     * @var array<string, string>
     */
    protected array $headers = [];

    /**
     * @param int    $statusCode Code de statut HTTP.
     * @param string $body       Corps de la réponse.
     */
    public function __construct(
        protected readonly int $statusCode = 200,
        protected readonly string $body = '',
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * {@inheritDoc}
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * {@inheritDoc}
     */
    public function getBody(): string
    {
        return $this->body;
    }

    /**
     * Ajoute ou remplace un en-tête HTTP.
     *
     * @param string $name  Nom de l'en-tête.
     * @param string $value Valeur de l'en-tête.
     *
     * @return static
     */
    public function withHeader(string $name, string $value): static
    {
        $this->headers[$name] = $value;

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->statusCode);

            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }

        echo $this->body;
    }
}
