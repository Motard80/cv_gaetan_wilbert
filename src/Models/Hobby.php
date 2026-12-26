<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Hobby.php
 *  Rôle     : Entité « Loisir ».
 *  Couche   : Models
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

/**
 * Représente un centre d'intérêt classé par catégorie.
 */
final class Hobby extends AbstractModel
{
    /**
     * @param string   $nom              Nom du loisir.
     * @param string   $description      Description associée.
     * @param int      $categorieId      Identifiant de la catégorie.
     * @param int|null $sousCategorieId  Identifiant de la sous-catégorie.
     * @param string   $categorieNom     Libellé de la catégorie (lecture seule).
     * @param string   $sousCategorieNom Libellé de la sous-catégorie (lecture seule).
     * @param int|null $id               Identifiant technique.
     */
    public function __construct(
        private readonly string $nom,
        private readonly string $description,
        private readonly int $categorieId,
        private readonly ?int $sousCategorieId = null,
        private readonly string $categorieNom = '',
        private readonly string $sousCategorieNom = '',
        ?int $id = null,
    ) {
        parent::__construct($id);
    }

    /**
     * Construit un loisir à partir d'un tableau associatif.
     *
     * @param array<string, mixed> $data Données sources.
     *
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['nom'] ?? ''),
            (string) ($data['description'] ?? ''),
            (int) ($data['categorie_id'] ?? 0),
            isset($data['sous_categorie_id']) && $data['sous_categorie_id'] !== null ? (int) $data['sous_categorie_id'] : null,
            (string) ($data['categorie_nom'] ?? ''),
            (string) ($data['sous_categorie_nom'] ?? ''),
            isset($data['id']) ? (int) $data['id'] : null,
        );
    }

    /**
     * Retourne le nom du loisir.
     *
     * @return string
     */
    public function getNom(): string
    {
        return $this->nom;
    }

    /**
     * Retourne la description.
     *
     * @return string
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * Retourne l'identifiant de la catégorie.
     *
     * @return int
     */
    public function getCategorieId(): int
    {
        return $this->categorieId;
    }

    /**
     * Retourne l'identifiant de la sous-catégorie.
     *
     * @return int|null
     */
    public function getSousCategorieId(): ?int
    {
        return $this->sousCategorieId;
    }

    /**
     * Retourne le libellé de la catégorie.
     *
     * @return string
     */
    public function getCategorieNom(): string
    {
        return $this->categorieNom;
    }

    /**
     * Retourne le libellé de la sous-catégorie.
     *
     * @return string
     */
    public function getSousCategorieNom(): string
    {
        return $this->sousCategorieNom;
    }

    /**
     * {@inheritDoc}
     */
    public function toArray(): array
    {
        return [
            'id'                 => $this->getId(),
            'nom'                => $this->nom,
            'description'        => $this->description,
            'categorie_id'       => $this->categorieId,
            'sous_categorie_id'  => $this->sousCategorieId,
            'categorie_nom'      => $this->categorieNom,
            'sous_categorie_nom' => $this->sousCategorieNom,
        ];
    }
}
