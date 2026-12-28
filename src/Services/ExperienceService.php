<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : ExperienceService.php
 *  Rôle     : Logique métier des expériences professionnelles.
 *  Couche   : Services
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Règle centrale : lorsque la case « en cours » est cochée, la date de fin est
 *  désactivée côté interface et forcée à NULL en base ; dans le cas contraire,
 *  la date de fin est obligatoire et doit être postérieure ou égale à la date
 *  de début. Ces vérifications complètent la contrainte CHECK du schéma.
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\Experience;
use App\Repositories\ExperienceRepository;
use App\Utils\Sanitizer;

/**
 * Orchestre la gestion des expériences professionnelles.
 */
final class ExperienceService
{
    /**
     * @param ExperienceRepository $experiences Dépôt des expériences.
     */
    public function __construct(
        private readonly ExperienceRepository $experiences,
    ) {
    }

    /**
     * Retourne les expériences selon des critères de recherche/filtrage/tri.
     *
     * @param array<string, mixed> $criteria Critères.
     *
     * @return array<int, Experience>
     */
    public function list(array $criteria = []): array
    {
        return $this->experiences->search($criteria);
    }

    /**
     * Retourne une expérience par son identifiant.
     *
     * @param int $id Identifiant.
     *
     * @return Experience|null
     */
    public function find(int $id): ?Experience
    {
        return $this->experiences->find($id);
    }

    /**
     * Crée ou met à jour une expérience professionnelle.
     *
     * @param int|null             $id   Identifiant (null pour une création).
     * @param array<string, mixed> $data Données brutes du formulaire.
     *
     * @return array{success: bool, errors: array<string, string>}
     */
    public function save(?int $id, array $data): array
    {
        $poste        = Sanitizer::text((string) ($data['poste'] ?? ''));
        $entreprise   = Sanitizer::text((string) ($data['entreprise'] ?? ''));
        $localisation = Sanitizer::text((string) ($data['localisation'] ?? ''));
        $description  = Sanitizer::text((string) ($data['description'] ?? ''));
        $dateDebut    = Sanitizer::text((string) ($data['date_debut'] ?? ''));
        $dateFin      = Sanitizer::text((string) ($data['date_fin'] ?? ''));
        $icon         = Sanitizer::text((string) ($data['icon'] ?? ''));
        $enCours      = $this->toBool($data['en_cours'] ?? false);

        // Lorsque l'expérience est en cours, la date de fin est ignorée.
        if ($enCours) {
            $dateFin = '';
        }

        $errors = [];

        if (mb_strlen($poste) < 2 || mb_strlen($poste) > 120) {
            $errors['poste'] = 'L’intitulé du poste doit comporter entre 2 et 120 caractères.';
        }

        if (mb_strlen($entreprise) < 2 || mb_strlen($entreprise) > 120) {
            $errors['entreprise'] = 'Le nom de l’entreprise doit comporter entre 2 et 120 caractères.';
        }

        if (mb_strlen($localisation) < 2 || mb_strlen($localisation) > 120) {
            $errors['localisation'] = 'La localisation doit comporter entre 2 et 120 caractères.';
        }

        if (mb_strlen($description) < 10) {
            $errors['description'] = 'La description des missions est obligatoire (au moins 10 caractères).';
        } elseif (mb_strlen($description) > 5000) {
            $errors['description'] = 'La description ne peut dépasser 5000 caractères.';
        }

        if (!$this->isValidDate($dateDebut)) {
            $errors['date_debut'] = 'La date de début est obligatoire (format attendu : AAAA-MM-JJ).';
        }

        if (!$enCours && !$this->isValidDate($dateFin)) {
            $errors['date_fin'] = 'La date de fin est obligatoire lorsque l’expérience n’est pas en cours.';
        }

        if (mb_strlen($icon) > 8) {
            $errors['icon'] = 'L’icône doit rester un symbole court (8 caractères maximum).';
        }

        // Cohérence chronologique.
        if ($errors === [] && !$enCours && $dateFin < $dateDebut) {
            $errors['date_fin'] = 'La date de fin doit être postérieure ou égale à la date de début.';
        }

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        $dateFinValue = $enCours ? null : $dateFin;

        if ($id === null) {
            $this->experiences->create($poste, $entreprise, $localisation, $description, $dateDebut, $dateFinValue, $enCours, $icon);
        } else {
            $this->experiences->update($id, $poste, $entreprise, $localisation, $description, $dateDebut, $dateFinValue, $enCours, $icon);
        }

        return ['success' => true, 'errors' => []];
    }

    /**
     * Supprime une expérience professionnelle.
     *
     * @param int $id Identifiant.
     *
     * @return bool Vrai si la suppression a réussi.
     */
    public function delete(int $id): bool
    {
        return $this->experiences->delete($id);
    }

    /**
     * Compte le nombre d'expériences.
     *
     * @return int
     */
    public function count(): int
    {
        return $this->experiences->count();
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

    /**
     * Vérifie qu'une date respecte le format AAAA-MM-JJ et existe réellement.
     *
     * @param string $date Date à contrôler.
     *
     * @return bool
     */
    private function isValidDate(string $date): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return false;
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
