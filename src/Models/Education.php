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
 *
 * Le niveau de formation est exprimé par une valeur textuelle stable (clé de
 * la constante NIVEAUX) : elle couvre à la fois les niveaux de compétence et
 * les niveaux de certification officiels du cadre national (RNCP). Les
 * formations dont le niveau n'a pas encore été renseigné portent la valeur
 * technique NIVEAU_NON_RENSEIGNE afin de rester affichables et filtrables.
 *
 * La propriété « enCours » traduit la case à cocher « en cours » : lorsqu'elle
 * est active, la formation est toujours suivie et la date de fin n'est pas
 * enregistrée (comme pour les expériences professionnelles).
 */
final class Education extends AbstractModel
{
    /**
     * Niveaux de formation proposés : niveaux de compétence puis titres
     * officiels (cadre national des certifications professionnelles, RNCP),
     * classés du plus élémentaire au plus élevé.
     *
     * @var array<string, string>
     */
    public const NIVEAUX = [
        'debutant'      => 'Débutant',
        'intermediaire' => 'Intermédiaire',
        'avance'        => 'Avancé',
        'expert'        => 'Expert',
        'rncp3'         => 'Titre RNCP Niveau 3 (CAP / BEP)',
        'rncp4'         => 'Titre RNCP Niveau 4 (Baccalauréat)',
        'rncp5'         => 'Titre RNCP Niveau 5 (BTS / DUT — Bac+2)',
        'rncp6'         => 'Titre RNCP Niveau 6 (Licence / Bachelor — Bac+3/4)',
        'rncp7'         => 'Titre RNCP Niveau 7 (Master / Ingénieur — Bac+5)',
        'rncp8'         => 'Titre RNCP Niveau 8 (Doctorat)',
    ];

    /**
     * Valeur technique des formations dont le niveau n'est pas renseigné
     * (reprise des enregistrements créés avant l'ajout du champ).
     *
     * @var string
     */
    public const NIVEAU_NON_RENSEIGNE = 'non_renseigne';

    /**
     * Libellé affiché pour un niveau non renseigné.
     *
     * @var string
     */
    public const NIVEAU_NON_RENSEIGNE_LIBELLE = 'Non renseigné';

    /**
     * @param string             $diplome      Intitulé du diplôme.
     * @param string             $etablissement Établissement.
     * @param string             $localisation Localisation.
     * @param string             $dateDebut    Date de début (texte libre).
     * @param string             $dateFin      Date de fin (texte libre).
     * @param bool               $enCours      Indique une formation toujours suivie.
     * @param string             $niveau       Niveau de formation (clé de NIVEAUX).
     * @param array<int, string> $description  Détails complémentaires.
     * @param string             $icon         Icône d'affichage (emoji ou symbole court).
     * @param int|null           $id           Identifiant technique.
     */
    public function __construct(
        private readonly string $diplome,
        private readonly string $etablissement,
        private readonly string $localisation,
        private readonly string $dateDebut,
        private readonly string $dateFin,
        private readonly bool $enCours = false,
        private readonly string $niveau = '',
        private readonly array $description = [],
        private readonly string $icon = '',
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

        // Une formation en cours ne conserve pas de date de fin.
        $enCours = (bool) ($data['en_cours'] ?? false);
        $dateFin = $enCours ? '' : (string) ($data['date_fin'] ?? '');

        return new self(
            (string) ($data['diplome'] ?? ''),
            (string) ($data['etablissement'] ?? ''),
            (string) ($data['localisation'] ?? ''),
            (string) ($data['date_debut'] ?? ''),
            $dateFin,
            $enCours,
            (string) ($data['niveau'] ?? ''),
            $description,
            (string) ($data['icon'] ?? ''),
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
     * Indique si la formation est toujours en cours.
     *
     * @return bool
     */
    public function isEnCours(): bool
    {
        return $this->enCours;
    }

    /**
     * Retourne la période formatée (ex. « 2015 — 2018 » ou « 2015 — En cours »).
     *
     * @return string
     */
    public function getPeriode(): string
    {
        $debut = trim($this->dateDebut);
        $fin   = $this->enCours ? 'En cours' : trim($this->dateFin);

        return trim($debut . ' — ' . $fin, ' —');
    }

    /**
     * Retourne la progression d'une formation en cours (durée écoulée).
     *
     * Les dates de formation étant du texte libre, la progression est exprimée
     * à partir de la date de début : « Depuis 2015 · 11 ans » lorsque l'année de
     * début est exploitable, « Depuis 2015 » sinon. Une formation terminée
     * retourne une chaîne vide.
     *
     * @return string
     */
    public function getProgression(): string
    {
        if (!$this->enCours) {
            return '';
        }

        $debut = trim($this->dateDebut);
        $label = $debut === '' ? 'En cours' : 'Depuis ' . $debut;

        $annees = $this->anneesEcoulees();

        if ($annees !== null && $annees > 0) {
            $label .= ' · ' . $annees . ' an' . ($annees > 1 ? 's' : '');
        }

        return $label;
    }

    /**
     * Calcule le nombre d'années écoulées depuis l'année de début.
     *
     * @return int|null Nombre d'années, ou null si l'année n'est pas exploitable.
     */
    private function anneesEcoulees(): ?int
    {
        if (preg_match('/(\d{4})/', $this->dateDebut, $matches) !== 1) {
            return null;
        }

        $annee     = (int) $matches[1];
        $courante  = (int) date('Y');

        if ($annee < 1900 || $annee > $courante) {
            return null;
        }

        return $courante - $annee;
    }

    /**
     * Retourne le niveau de formation (clé de NIVEAUX).
     *
     * @return string
     */
    public function getNiveau(): string
    {
        return $this->niveau;
    }

    /**
     * Retourne le libellé du niveau de formation.
     *
     * @return string
     */
    public function getNiveauLibelle(): string
    {
        return self::NIVEAUX[$this->niveau] ?? self::NIVEAU_NON_RENSEIGNE_LIBELLE;
    }

    /**
     * Retourne l'icône d'affichage de la formation (chaîne vide si aucune).
     *
     * @return string
     */
    public function getIcon(): string
    {
        return $this->icon;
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
            'en_cours'      => $this->enCours,
            'niveau'        => $this->niveau,
            'niveau_libelle' => $this->getNiveauLibelle(),
            'description'   => $this->description,
            'icon'          => $this->icon,
        ];
    }
}
