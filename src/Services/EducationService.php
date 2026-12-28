<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : EducationService.php
 *  Rôle     : Logique métier des formations.
 *  Couche   : Services
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Une formation est décrite par un diplôme, un établissement, une localisation,
 *  une période (dates libres) et une liste de détails (une puce par ligne). Le
 *  service valide les champs obligatoires avant toute écriture puis délègue la
 *  persistance au dépôt.
 *
 *  Règle du statut : lorsque la case « en cours » est cochée, la date de fin est
 *  désactivée côté interface et forcée à vide en base, comme pour les
 *  expériences professionnelles.
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\Education;
use App\Repositories\EducationRepository;
use App\Utils\Sanitizer;

/**
 * Orchestre la gestion des formations.
 */
final class EducationService
{
    /**
     * @param EducationRepository $education Dépôt des formations.
     */
    public function __construct(
        private readonly EducationRepository $education,
    ) {
    }

    /**
     * Retourne les formations selon des critères de recherche/tri.
     *
     * @param array<string, mixed> $criteria Critères.
     *
     * @return array<int, Education>
     */
    public function list(array $criteria = []): array
    {
        return $this->education->search($criteria);
    }

    /**
     * Retourne une formation par son identifiant.
     *
     * @param int $id Identifiant.
     *
     * @return Education|null
     */
    public function find(int $id): ?Education
    {
        return $this->education->find($id);
    }

    /**
     * Crée ou met à jour une formation.
     *
     * @param int|null             $id   Identifiant (null pour une création).
     * @param array<string, mixed> $data Données brutes du formulaire.
     *
     * @return array{success: bool, errors: array<string, string>}
     */
    public function save(?int $id, array $data): array
    {
        $diplome       = Sanitizer::text((string) ($data['diplome'] ?? ''));
        $etablissement = Sanitizer::text((string) ($data['etablissement'] ?? ''));
        $localisation  = Sanitizer::text((string) ($data['localisation'] ?? ''));
        $dateDebut     = Sanitizer::text((string) ($data['date_debut'] ?? ''));
        $dateFin       = Sanitizer::text((string) ($data['date_fin'] ?? ''));
        $niveau        = Sanitizer::text((string) ($data['niveau'] ?? ''));
        $description   = Sanitizer::text((string) ($data['description'] ?? ''));
        $enCours       = $this->toBool($data['en_cours'] ?? false);

        // Lorsque la formation est en cours, la date de fin est ignorée.
        if ($enCours) {
            $dateFin = '';
        }

        $errors = [];

        if (mb_strlen($diplome) < 2 || mb_strlen($diplome) > 150) {
            $errors['diplome'] = 'L’intitulé du diplôme doit comporter entre 2 et 150 caractères.';
        }

        if (mb_strlen($etablissement) < 2 || mb_strlen($etablissement) > 150) {
            $errors['etablissement'] = 'Le nom de l’établissement doit comporter entre 2 et 150 caractères.';
        }

        if (mb_strlen($localisation) > 120) {
            $errors['localisation'] = 'La localisation ne peut dépasser 120 caractères.';
        }

        if ($dateDebut === '' || mb_strlen($dateDebut) > 60) {
            $errors['date_debut'] = 'La date de début est obligatoire (60 caractères maximum).';
        }

        if (mb_strlen($dateFin) > 60) {
            $errors['date_fin'] = 'La date de fin ne peut dépasser 60 caractères.';
        }

        if (!array_key_exists($niveau, Education::NIVEAUX)) {
            $errors['niveau'] = 'Veuillez sélectionner un niveau de formation valide.';
        }

        if (mb_strlen($description) > 5000) {
            $errors['description'] = 'La description ne peut dépasser 5000 caractères.';
        }

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        if ($id === null) {
            $this->education->create($diplome, $etablissement, $localisation, $dateDebut, $dateFin, $enCours, $niveau, $description);
        } else {
            $this->education->update($id, $diplome, $etablissement, $localisation, $dateDebut, $dateFin, $enCours, $niveau, $description);
        }

        return ['success' => true, 'errors' => []];
    }

    /**
     * Supprime une formation.
     *
     * @param int $id Identifiant.
     *
     * @return bool Vrai si la suppression a réussi.
     */
    public function delete(int $id): bool
    {
        return $this->education->delete($id);
    }

    /**
     * Compte le nombre de formations.
     *
     * @return int
     */
    public function count(): int
    {
        return $this->education->count();
    }

    /**
     * Indique si une valeur représente une case cochée.
     *
     * @param mixed $value Valeur brute.
     *
     * @return bool
     */
    private function toBool(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 'on', 'true', 'yes'], true);
    }
}
