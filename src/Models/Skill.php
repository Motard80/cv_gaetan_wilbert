<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Skill.php
 *  Rôle     : Entité « Compétence ».
 *  Couche   : Models
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

/**
 * Représente une compétence individuelle classée par catégorie.
 *
 * Le niveau de maîtrise est exprimé sur une échelle de 1 à 5. Les libellés de
 * catégorie et de sous-catégorie sont renseignés par le dépôt au moment de la
 * lecture (jointure) afin de faciliter l'affichage, sans requête supplémentaire.
 */
final class Skill extends AbstractModel
{
    /**
     * Libellés associés aux niveaux de maîtrise.
     *
     * @var array<int, string>
     */
    public const NIVEAUX = [
        1 => 'Notions',
        2 => 'Débutant',
        3 => 'Intermédiaire',
        4 => 'Avancé',
        5 => 'Expert',
    ];

    /**
     * @param string   $nom             Nom de la compétence.
     * @param int      $niveau          Niveau de maîtrise (1 à 5).
     * @param string   $info            Informations complémentaires.
     * @param int      $categorieId     Identifiant de la catégorie.
     * @param int|null $sousCategorieId Identifiant de la sous-catégorie.
     * @param string   $categorieNom    Libellé de la catégorie (lecture seule).
     * @param string   $sousCategorieNom Libellé de la sous-catégorie (lecture seule).
     * @param int      $position        Position dans l'ordre d'affichage.
     * @param int|null $id              Identifiant technique.
     */
    public function __construct(
        private readonly string $nom,
        private readonly int $niveau,
        private readonly string $info,
        private readonly int $categorieId,
        private readonly ?int $sousCategorieId = null,
        private readonly string $categorieNom = '',
        private readonly string $sousCategorieNom = '',
        private readonly int $position = 0,
        ?int $id = null,
    ) {
        parent::__construct($id);
    }

    /**
     * Construit une compétence à partir d'un tableau associatif.
     *
     * @param array<string, mixed> $data Données sources.
     *
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['nom'] ?? ''),
            (int) ($data['niveau'] ?? 0),
            (string) ($data['info'] ?? ''),
            (int) ($data['categorie_id'] ?? 0),
            isset($data['sous_categorie_id']) && $data['sous_categorie_id'] !== null ? (int) $data['sous_categorie_id'] : null,
            (string) ($data['categorie_nom'] ?? ''),
            (string) ($data['sous_categorie_nom'] ?? ''),
            (int) ($data['position'] ?? 0),
            isset($data['id']) ? (int) $data['id'] : null,
        );
    }

    /**
     * Retourne le nom de la compétence.
     *
     * @return string
     */
    public function getNom(): string
    {
        return $this->nom;
    }

    /**
     * Retourne le niveau de maîtrise (1 à 5).
     *
     * @return int
     */
    public function getNiveau(): int
    {
        return $this->niveau;
    }

    /**
     * Retourne le libellé du niveau de maîtrise.
     *
     * @return string
     */
    public function getNiveauLibelle(): string
    {
        return self::NIVEAUX[$this->niveau] ?? '';
    }

    /**
     * Retourne les informations complémentaires.
     *
     * @return string
     */
    public function getInfo(): string
    {
        return $this->info;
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
     * Retourne la position dans l'ordre d'affichage.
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
            'id'                => $this->getId(),
            'nom'               => $this->nom,
            'niveau'            => $this->niveau,
            'info'              => $this->info,
            'categorie_id'      => $this->categorieId,
            'sous_categorie_id' => $this->sousCategorieId,
            'categorie_nom'     => $this->categorieNom,
            'sous_categorie_nom' => $this->sousCategorieNom,
            'position'          => $this->position,
        ];
    }
}
