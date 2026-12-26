<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Identity.php
 *  Rôle     : Entité « Identité » (coordonnées et présentation).
 *  Couche   : Models
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

/**
 * Regroupe les informations d'identité affichées sur le site public :
 * adresse postale, numéro de téléphone et adresse e-mail (champs requis),
 * ainsi que le nom, l'intitulé et le résumé.
 */
final class Identity extends AbstractModel
{
    /**
     * @param string $nom       Nom complet.
     * @param string $titre     Intitulé de poste.
     * @param string $adresse   Adresse postale.
     * @param string $telephone Numéro de téléphone.
     * @param string $email     Adresse e-mail.
     * @param string $resume    Résumé / accroche.
     */
    public function __construct(
        private readonly string $nom,
        private readonly string $titre,
        private readonly string $adresse,
        private readonly string $telephone,
        private readonly string $email,
        private readonly string $resume,
    ) {
        parent::__construct(1);
    }

    /**
     * Construit une identité à partir d'un tableau associatif.
     *
     * @param array<string, mixed> $data Données sources.
     *
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['nom'] ?? ''),
            (string) ($data['titre'] ?? ''),
            (string) ($data['adresse'] ?? ''),
            (string) ($data['telephone'] ?? ''),
            (string) ($data['email'] ?? ''),
            (string) ($data['resume'] ?? ''),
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
     * Retourne l'adresse postale.
     *
     * @return string
     */
    public function getAdresse(): string
    {
        return $this->adresse;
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
     * Retourne l'adresse e-mail.
     *
     * @return string
     */
    public function getEmail(): string
    {
        return $this->email;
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
     * {@inheritDoc}
     */
    public function toArray(): array
    {
        return [
            'nom'       => $this->nom,
            'titre'     => $this->titre,
            'adresse'   => $this->adresse,
            'telephone' => $this->telephone,
            'email'     => $this->email,
            'resume'    => $this->resume,
        ];
    }
}
