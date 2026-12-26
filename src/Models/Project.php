<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Project.php
 *  Rôle     : Entité « Projet ».
 *  Couche   : Models
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

/**
 * Représente un projet réalisé.
 */
final class Project extends AbstractModel
{
    /**
     * @param string             $nom          Nom du projet.
     * @param string             $description  Description du projet.
     * @param array<int, string> $technologies Technologies employées.
     * @param string             $lien         Lien vers le projet.
     * @param int|null           $id           Identifiant technique.
     */
    public function __construct(
        private readonly string $nom,
        private readonly string $description,
        private readonly array $technologies = [],
        private readonly string $lien = '',
        ?int $id = null,
    ) {
        parent::__construct($id);
    }

    /**
     * Construit un projet à partir d'un tableau associatif.
     *
     * @param array<string, mixed> $data Données sources.
     *
     * @return self
     */
    public static function fromArray(array $data): self
    {
        /** @var array<int, string> $technologies */
        $technologies = is_array($data['technologies'] ?? null) ? array_values($data['technologies']) : [];

        return new self(
            (string) ($data['nom'] ?? ''),
            (string) ($data['description'] ?? ''),
            $technologies,
            (string) ($data['lien'] ?? ''),
            isset($data['id']) ? (int) $data['id'] : null,
        );
    }

    /**
     * Retourne le nom du projet.
     *
     * @return string
     */
    public function getNom(): string
    {
        return $this->nom;
    }

    /**
     * Retourne la description du projet.
     *
     * @return string
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * Retourne les technologies employées.
     *
     * @return array<int, string>
     */
    public function getTechnologies(): array
    {
        return $this->technologies;
    }

    /**
     * Retourne le lien vers le projet.
     *
     * @return string
     */
    public function getLien(): string
    {
        return $this->lien;
    }

    /**
     * Indique si le projet dispose d'un lien exploitable.
     *
     * @return bool
     */
    public function hasLien(): bool
    {
        return $this->lien !== '' && $this->lien !== '[À COMPLÉTER]';
    }

    /**
     * {@inheritDoc}
     */
    public function toArray(): array
    {
        return [
            'id'           => $this->getId(),
            'nom'          => $this->nom,
            'description'  => $this->description,
            'technologies' => $this->technologies,
            'lien'         => $this->lien,
        ];
    }
}
