<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : ControllerInterface.php
 *  Rôle     : Contrat commun à tous les contrôleurs.
 *  Couche   : Contracts
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Contracts;

/**
 * Contrat implémenté par tous les contrôleurs de l'application.
 *
 * Le routeur manipule exclusivement cette interface : il ne connaît jamais la
 * classe concrète du contrôleur qu'il invoque (polymorphisme).
 */
interface ControllerInterface
{
    /**
     * Retourne un identifiant lisible du contrôleur.
     *
     * Utilisé notamment pour la journalisation et le débogage.
     *
     * @return string
     */
    public function name(): string;
}
