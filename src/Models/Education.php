<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Education.php
 *  Rôle     : Entité « Formation ».
 *  Couche   : Models
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

/**
 * Représente une formation ou un diplôme.
 */
final class Education extends AbstractModel
{
    /**
     * @param string             $diplome      Intitulé du diplôme.
     * @param string             $etablissement Établissement.
     * @param string             $localisation Localisation.
     * @param string             $dateDebut    Date de début (texte libre).
     * @param string             $dateFin      Date de fin (texte libre).
     * @param array<int, string> $description  Détails complémentaires.
     * @param int|null           $id           Identifiant technique.
     */
    public function __construct(
        private readonly string $diplome,
        private readonly string $etablissement,
        private readonly string $localisation,
        private readonly string $dateDebut,
        private readonly string $dateFin,
        private readonly array $description = [],
        ?int $id = null,
    ) {
        parent::__construct($id);
    }

    /**
     * Construit une formation à partir d'un tableau associatif.
     *
     * @param array<string, mixed> $data Données sources.
     *
     * @return self
     */
    public static function fromArray(array $data): self
    {
        /** @var array<int, string> $description */
        $description = is_array($data['description'] ?? null) ? array_values($data['description']) : [];

        return new self(
            (string) ($data['diplome'] ?? ''),
            (string) ($data['etablissement'] ?? ''),
            (string) ($data['localisation'] ?? ''),
            (string) ($data['date_debut'] ?? ''),
            (string) ($data['date_fin'] ?? ''),
            $description,
            isset($data['id']) ? (int) $data['id'] : null,
        );
    }

    /**
     * Retourne l'intitulé du diplôme.
     *
     * @return string
     */
    public function getDiplome(): string
    {
        return $this->diplome;
    }

    /**
     * Retourne l'établissement.
     *
     * @return string
     */
    public function getEtablissement(): string
    {
        return $this->etablissement;
    }

    /**
     * Retourne la localisation.
     *
     * @return string
     */
    public function getLocalisation(): string
    {
        return $this->localisation;
    }

    /**
     * Retourne la date de début.
     *
     * @return string
     */
    public function getDateDebut(): string
    {
        return $this->dateDebut;
    }

    /**
     * Retourne la date de fin.
     *
     * @return string
     */
    public function getDateFin(): string
    {
        return $this->dateFin;
    }

    /**
     * Retourne les détails de la formation.
     *
     * @return array<int, string>
     */
    public function getDescription(): array
    {
        return $this->description;
    }

    /**
     * {@inheritDoc}
     */
    public function toArray(): array
    {
        return [
            'id'            => $this->getId(),
            'diplome'       => $this->diplome,
            'etablissement' => $this->etablissement,
            'localisation'  => $this->localisation,
            'date_debut'    => $this->dateDebut,
            'date_fin'      => $this->dateFin,
            'description'   => $this->description,
        ];
    }
}
