<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Profile.php
 *  Rôle     : Entité « Profil » (identité et résumé).
 *  Couche   : Models
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

/**
 * Représente le profil principal présenté en tête de CV.
 *
 * Toutes les propriétés sont privées et exposées via des accesseurs typés.
 */
final class Profile extends AbstractModel
{
    /**
     * @param string                $nom          Nom complet.
     * @param string                $titre        Intitulé de poste recherché.
     * @param string                $email        Adresse e-mail de contact.
     * @param string                $telephone    Numéro de téléphone.
     * @param string                $localisation Localisation géographique.
     * @param string                $resume       Résumé / accroche.
     * @param array<int, array{libelle: string, url: string}> $liens Liens externes.
     */
    public function __construct(
        private readonly string $nom,
        private readonly string $titre,
        private readonly string $email,
        private readonly string $telephone,
        private readonly string $localisation,
        private readonly string $resume,
        private readonly array $liens = [],
    ) {
        parent::__construct(null);
    }

    /**
     * Construit un profil à partir d'un tableau associatif.
     *
     * @param array<string, mixed> $data Données sources.
     *
     * @return self
     */
    public static function fromArray(array $data): self
    {
        /** @var array<int, array{libelle: string, url: string}> $liens */
        $liens = is_array($data['liens'] ?? null) ? $data['liens'] : [];

        return new self(
            (string) ($data['nom'] ?? ''),
            (string) ($data['titre'] ?? ''),
            (string) ($data['email'] ?? ''),
            (string) ($data['telephone'] ?? ''),
            (string) ($data['localisation'] ?? ''),
            (string) ($data['resume'] ?? ''),
            $liens,
        );
    }

    /**
     * Retourne le nom complet.
     *
     * @return string
     */
    public function getNom(): string
    {
        return $this->nom;
    }

    /**
     * Retourne l'intitulé de poste.
     *
     * @return string
     */
    public function getTitre(): string
    {
        return $this->titre;
    }

    /**
     * Retourne l'adresse e-mail.
     *
     * @return string
     */
    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * Retourne le numéro de téléphone.
     *
     * @return string
     */
    public function getTelephone(): string
    {
        return $this->telephone;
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
     * Retourne le résumé / accroche.
     *
     * @return string
     */
    public function getResume(): string
    {
        return $this->resume;
    }

    /**
     * Retourne les liens externes du profil.
     *
     * @return array<int, array{libelle: string, url: string}>
     */
    public function getLiens(): array
    {
        return $this->liens;
    }

    /**
     * {@inheritDoc}
     */
    public function toArray(): array
    {
        return [
            'nom'          => $this->nom,
            'titre'        => $this->titre,
            'email'        => $this->email,
            'telephone'    => $this->telephone,
            'localisation' => $this->localisation,
            'resume'       => $this->resume,
            'liens'        => $this->liens,
        ];
    }
}
