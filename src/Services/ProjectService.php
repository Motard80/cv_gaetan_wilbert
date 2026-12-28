<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : ProjectService.php
 *  Rôle     : Logique métier des projets.
 *  Couche   : Services
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Un projet est décrit par un nom, une description, une liste de technologies
 *  (une par ligne) et un lien facultatif. Le service valide les champs puis
 *  délègue la persistance au dépôt.
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\Project;
use App\Repositories\ProjectRepository;
use App\Utils\Sanitizer;

/**
 * Orchestre la gestion des projets.
 */
final class ProjectService
{
    /**
     * @param ProjectRepository $projects Dépôt des projets.
     */
    public function __construct(
        private readonly ProjectRepository $projects,
    ) {
    }

    /**
     * Retourne les projets selon des critères de recherche/tri.
     *
     * @param array<string, mixed> $criteria Critères.
     *
     * @return array<int, Project>
     */
    public function list(array $criteria = []): array
    {
        return $this->projects->search($criteria);
    }

    /**
     * Retourne un projet par son identifiant.
     *
     * @param int $id Identifiant.
     *
     * @return Project|null
     */
    public function find(int $id): ?Project
    {
        return $this->projects->find($id);
    }

    /**
     * Crée ou met à jour un projet.
     *
     * @param int|null             $id   Identifiant (null pour une création).
     * @param array<string, mixed> $data Données brutes du formulaire.
     *
     * @return array{success: bool, errors: array<string, string>}
     */
    public function save(?int $id, array $data): array
    {
        $nom          = Sanitizer::text((string) ($data['nom'] ?? ''));
        $description  = Sanitizer::text((string) ($data['description'] ?? ''));
        $technologies = Sanitizer::text((string) ($data['technologies'] ?? ''));
        $lien         = Sanitizer::text((string) ($data['lien'] ?? ''));

        $errors = [];

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 150) {
            $errors['nom'] = 'Le nom du projet doit comporter entre 2 et 150 caractères.';
        }

        if (mb_strlen($description) > 2000) {
            $errors['description'] = 'La description ne peut dépasser 2000 caractères.';
        }

        if (mb_strlen($technologies) > 1000) {
            $errors['technologies'] = 'La liste des technologies ne peut dépasser 1000 caractères.';
        }

        if (mb_strlen($lien) > 255) {
            $errors['lien'] = 'Le lien ne peut dépasser 255 caractères.';
        }

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        if ($id === null) {
            $this->projects->create($nom, $description, $technologies, $lien);
        } else {
            $this->projects->update($id, $nom, $description, $technologies, $lien);
        }

        return ['success' => true, 'errors' => []];
    }

    /**
     * Supprime un projet.
     *
     * @param int $id Identifiant.
     *
     * @return bool Vrai si la suppression a réussi.
     */
    public function delete(int $id): bool
    {
        return $this->projects->delete($id);
    }

    /**
     * Compte le nombre de projets.
     *
     * @return int
     */
    public function count(): int
    {
        return $this->projects->count();
    }
}
