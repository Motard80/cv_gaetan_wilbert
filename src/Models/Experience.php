<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Experience.php
 *  Rôle     : Entité « Expérience professionnelle ».
 *  Couche   : Models
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

/**
 * Représente une expérience professionnelle.
 *
 * La propriété « enCours » traduit la case à cocher « en cours » : lorsque
 * celle-ci est active, la date de fin est nécessairement nulle. La base garantit
 * cette cohérence par une contrainte CHECK ; l'entité en assure la restitution.
 */
final class Experience extends AbstractModel
{
    /**
     * @param string      $poste        Intitulé du poste.
     * @param string      $entreprise   Nom de l'employeur.
     * @param string      $localisation Lieu de l'expérience.
     * @param string      $description  Description détaillée des missions.
     * @param string      $dateDebut    Date de début (AAAA-MM-JJ).
     * @param string|null $dateFin      Date de fin (AAAA-MM-JJ) ou null si en cours.
     * @param bool        $enCours      Indique une expérience toujours active.
     * @param string      $icon         Icône d'affichage (emoji ou symbole court).
     * @param int|null    $id           Identifiant technique.
     */
    public function __construct(
        private readonly string $poste,
        private readonly string $entreprise,
        private readonly string $localisation,
        private readonly string $description,
        private readonly string $dateDebut,
        private readonly ?string $dateFin,
        private readonly bool $enCours,
        private readonly string $icon = '',
        ?int $id = null,
    ) {
        parent::__construct($id);
    }

    /**
     * Construit une expérience à partir d'un tableau associatif.
     *
     * @param array<string, mixed> $data Données sources.
     *
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $enCours = (bool) ($data['en_cours'] ?? false);
        $dateFin = $enCours ? null : (($data['date_fin'] ?? null) !== null ? (string) $data['date_fin'] : null);

        return new self(
            (string) ($data['poste'] ?? ''),
            (string) ($data['entreprise'] ?? ''),
            (string) ($data['localisation'] ?? ''),
            (string) ($data['description'] ?? ''),
            (string) ($data['date_debut'] ?? ''),
            $dateFin,
            $enCours,
            (string) ($data['icon'] ?? ''),
            isset($data['id']) ? (int) $data['id'] : null,
        );
    }

    /**
     * Retourne l'intitulé du poste.
     *
     * @return string
     */
    public function getPoste(): string
    {
        return $this->poste;
    }

    /**
     * Retourne le nom de l'employeur.
     *
     * @return string
     */
    public function getEntreprise(): string
    {
        return $this->entreprise;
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
     * Retourne la description complète des missions.
     *
     * @return string
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * Retourne les missions sous forme de liste (une ligne par puce).
     *
     * @return array<int, string>
     */
    public function getMissions(): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $this->description) ?: [];

        return array_values(array_filter(array_map('trim', $lines), static fn (string $line): bool => $line !== ''));
    }

    /**
     * Retourne l'icône d'affichage de l'expérience (chaîne vide si aucune).
     *
     * @return string
     */
    public function getIcon(): string
    {
        return $this->icon;
    }

    /**
     * Retourne la date de début (AAAA-MM-JJ).
     *
     * @return string
     */
    public function getDateDebut(): string
    {
        return $this->dateDebut;
    }

    /**
     * Retourne la date de fin (AAAA-MM-JJ) ou null.
     *
     * @return string|null
     */
    public function getDateFin(): ?string
    {
        return $this->dateFin;
    }

    /**
     * Indique si l'expérience est toujours en cours.
     *
     * @return bool
     */
    public function isEnCours(): bool
    {
        return $this->enCours;
    }

    /**
     * Retourne la période formatée (ex. « Janvier 2020 — Aujourd'hui »).
     *
     * @return string
     */
    public function getPeriode(): string
    {
        $debut = self::formatDate($this->dateDebut);
        $fin   = $this->enCours ? "Aujourd'hui" : self::formatDate((string) $this->dateFin);

        return trim($debut . ' — ' . $fin, ' —');
    }

    /**
     * Formate une date AAAA-MM-JJ en « Mois AAAA » (retourne la valeur brute
     * si elle n'est pas exploitable).
     *
     * @param string $date Date au format AAAA-MM-JJ.
     *
     * @return string
     */
    private static function formatDate(string $date): string
    {
        $parts = explode('-', $date);

        if (count($parts) !== 3) {
            return $date;
        }

        $mois = [
            1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
            'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre',
        ];

        $moisNumero = (int) $parts[1];

        if ($moisNumero < 1 || $moisNumero > 12) {
            return $date;
        }

        return $mois[$moisNumero] . ' ' . $parts[0];
    }

    /**
     * {@inheritDoc}
     */
    public function toArray(): array
    {
        return [
            'id'           => $this->getId(),
            'poste'        => $this->poste,
            'entreprise'   => $this->entreprise,
            'localisation' => $this->localisation,
            'description'  => $this->description,
            'date_debut'   => $this->dateDebut,
            'date_fin'     => $this->dateFin,
            'en_cours'     => $this->enCours,
            'icon'         => $this->icon,
        ];
    }
}
