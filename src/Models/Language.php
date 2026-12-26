<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Language.php
 *  Rôle     : Entité « Langue ».
 *  Couche   : Models
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

/**
 * Représente une langue pratiquée et son niveau.
 */
final class Language extends AbstractModel
{
    /**
     * @param string   $nom    Nom de la langue.
     * @param string   $niveau Niveau de maîtrise.
     * @param int|null $id     Identifiant technique.
     */
    public function __construct(
        private readonly string $nom,
        private readonly string $niveau,
        ?int $id = null,
    ) {
        parent::__construct($id);
    }

    /**
     * Construit une langue à partir d'un tableau associatif.
     *
     * @param array<string, mixed> $data Données sources.
     *
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['nom'] ?? ''),
            (string) ($data['niveau'] ?? ''),
            isset($data['id']) ? (int) $data['id'] : null,
        );
    }

    /**
     * Retourne le nom de la langue.
     *
     * @return string
     */
    public function getNom(): string
    {
        return $this->nom;
    }

    /**
     * Retourne le niveau de maîtrise.
     *
     * @return string
     */
    public function getNiveau(): string
    {
        return $this->niveau;
    }

    /**
     * {@inheritDoc}
     */
    public function toArray(): array
    {
        return [
            'id'     => $this->getId(),
            'nom'    => $this->nom,
            'niveau' => $this->niveau,
        ];
    }
}
