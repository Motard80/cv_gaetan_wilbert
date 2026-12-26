<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Category.php
 *  Rôle     : Entité « Catégorie / sous-catégorie ».
 *  Couche   : Models
 *  Auteur   : Gaétan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

/**
 * Représente une catégorie de premier niveau ou une sous-catégorie.
 *
 * Une même entité sert les deux niveaux : une catégorie racine possède
 * parentId = null, une sous-catégorie référence sa catégorie parente. Le champ
 * « type » rattache la catégorie au module concerné (compétence ou loisir).
 */
final class Category extends AbstractModel
{
    /**
     * @param string   $nom      Libellé de la catégorie.
     * @param string   $type     Module concerné (« competence » ou « loisir »).
     * @param int|null $parentId Identifiant de la catégorie parente (null si racine).
     * @param int      $position Ordre d'affichage.
     * @param int|null $id       Identifiant technique.
     */
    public function __construct(
        private readonly string $nom,
        private readonly string $type,
        private readonly ?int $parentId = null,
        private readonly int $position = 0,
        ?int $id = null,
    ) {
        parent::__construct($id);
    }

    /**
     * Construit une catégorie à partir d'un tableau associatif.
     *
     * @param array<string, mixed> $data Données sources.
     *
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['nom'] ?? ''),
            (string) ($data['type'] ?? 'competence'),
            isset($data['parent_id']) && $data['parent_id'] !== null ? (int) $data['parent_id'] : null,
            (int) ($data['position'] ?? 0),
            isset($data['id']) ? (int) $data['id'] : null,
        );
    }

    /**
     * Retourne le libellé de la catégorie.
     *
     * @return string
     */
    public function getNom(): string
    {
        return $this->nom;
    }

    /**
     * Retourne le module concerné (« competence » ou « loisir »).
     *
     * @return string
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * Retourne l'identifiant de la catégorie parente.
     *
     * @return int|null
     */
    public function getParentId(): ?int
    {
        return $this->parentId;
    }

    /**
     * Indique si la catégorie est de premier niveau.
     *
     * @return bool
     */
    public function isRoot(): bool
    {
        return $this->parentId === null;
    }

    /**
     * Retourne l'ordre d'affichage.
     *
     * @return int
     */
    public function getPosition(): int
    {
        return $this->position;
    }

    /**
     * {@inheritDoc}
     */
    public function toArray(): array
    {
        return [
            'id'        => $this->getId(),
            'nom'       => $this->nom,
            'type'      => $this->type,
            'parent_id' => $this->parentId,
            'position'  => $this->position,
        ];
    }
}
