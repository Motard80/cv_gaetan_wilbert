<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : ResponseInterface.php
 *  Rôle     : Contrat commun à toutes les réponses HTTP.
 *  Couche   : Contracts
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Contracts;

/**
 * Contrat implémenté par toutes les réponses HTTP.
 *
 * Les contrôleurs retournent des ResponseInterface, ce qui permet de composer
 * des réponses HTML, JSON ou de redirection de façon uniforme.
 */
interface ResponseInterface
{
    /**
     * Retourne le code de statut HTTP de la réponse.
     *
     * @return int
     */
    public function getStatusCode(): int;

    /**
     * Retourne les en-têtes HTTP de la réponse.
     *
     * @return array<string, string> Table « nom d'en-tête => valeur ».
     */
    public function getHeaders(): array;

    /**
     * Retourne le corps de la réponse.
     *
     * @return string
     */
    public function getBody(): string;

    /**
     * Émet la réponse : code de statut, en-têtes puis corps.
     *
     * @return void
     */
    public function send(): void;
}
