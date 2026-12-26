<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AbstractModel.php
 *  Rôle     : Entité de base (abstraite).
 *  Couche   : Core
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Une entité ne porte que des données : aucune logique métier, aucun accès
 *  aux données. Elle expose ses données par des accesseurs typés et sait se
 *  sérialiser en tableau.
 */

declare(strict_types=1);

namespace App\Core;

/**
 * Base commune à toutes les entités de l'application.
 */
abstract class AbstractModel
{
    /**
     * Identifiant technique optionnel de l'entité.
     *
     * @var int|null
     */
    private ?int $id;

    /**
     * @param int|null $id Identifiant de l'entité (null si non persistant).
     */
    public function __construct(?int $id = null)
    {
        $this->id = $id;
    }

    /**
     * Retourne l'identifiant de l'entité.
     *
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Sérialise l'entité en tableau associatif.
     *
     * @return array<string, mixed>
     */
    abstract public function toArray(): array;
}
