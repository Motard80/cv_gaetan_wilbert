<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : HobbyService.php
 *  Rôle     : Logique métier des loisirs (centres d'intérêt).
 *  Couche   : Services
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le classement s'appuie sur le même système de catégories / sous-catégories
 *  que les compétences (module « loisir »). Le service valide la saisie et
 *  garantit la cohérence du rattachement avant de déléguer la persistance.
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\Hobby;
use App\Repositories\CategoryRepository;
use App\Repositories\HobbyRepository;
use App\Utils\Sanitizer;

/**
 * Orchestre la gestion des loisirs.
 */
final class HobbyService
{
    /**
     * @param HobbyRepository    $hobbies    Dépôt des loisirs.
     * @param CategoryRepository $categories Dépôt des catégories.
     */
    public function __construct(
        private readonly HobbyRepository $hobbies,
        private readonly CategoryRepository $categories,
    ) {
    }

    /**
     * Retourne les loisirs selon des critères de recherche/filtrage/tri.
     *
     * @param array<string, mixed> $criteria Critères.
     *
     * @return array<int, Hobby>
     */
    public function list(array $criteria = []): array
    {
        return $this->hobbies->search($criteria);
    }

    /**
     * Retourne un loisir par son identifiant.
     *
     * @param int $id Identifiant.
     *
     * @return Hobby|null
     */
    public function find(int $id): ?Hobby
    {
        return $this->hobbies->find($id);
    }

    /**
     * Crée ou met à jour un loisir.
     *
     * @param int|null             $id   Identifiant (null pour une création).
     * @param array<string, mixed> $data Données brutes du formulaire.
     *
     * @return array{success: bool, errors: array<string, string>}
     */
    public function save(?int $id, array $data): array
    {
        $nom             = Sanitizer::text((string) ($data['nom'] ?? ''));
        $description     = Sanitizer::text((string) ($data['description'] ?? ''));
        $categorieId     = (int) ($data['categorie_id'] ?? 0);
        $sousCategorieId = $this->parseOptionalId((string) ($data['sous_categorie_id'] ?? ''));

        $errors = [];

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $errors['nom'] = 'Le nom du loisir doit comporter entre 2 et 100 caractères.';
        }

        if (mb_strlen($description) > 1000) {
            $errors['description'] = 'La description ne peut dépasser 1000 caractères.';
        }

        $categorie = $categorieId > 0 ? $this->categories->find($categorieId) : null;

        if ($categorie === null) {
            $errors['categorie_id'] = 'Merci de sélectionner une catégorie valide.';
        } elseif (!$categorie->isRoot() || $categorie->getType() !== 'loisir') {
            $errors['categorie_id'] = 'La catégorie sélectionnée n’est pas une catégorie de loisirs valide.';
        }

        if ($sousCategorieId !== null) {
            $sousCategorie = $this->categories->find($sousCategorieId);

            if ($sousCategorie === null) {
                $errors['sous_categorie_id'] = 'La sous-catégorie sélectionnée est introuvable.';
            } elseif ($sousCategorie->getParentId() !== $categorieId) {
                $errors['sous_categorie_id'] = 'La sous-catégorie ne dépend pas de la catégorie choisie.';
            }
        }

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        $descriptionValue = $description === '' ? null : $description;

        if ($id === null) {
            $this->hobbies->create($nom, $descriptionValue, $categorieId, $sousCategorieId);
        } else {
            $this->hobbies->update($id, $nom, $descriptionValue, $categorieId, $sousCategorieId);
        }

        return ['success' => true, 'errors' => []];
    }

    /**
     * Supprime un loisir.
     *
     * @param int $id Identifiant.
     *
     * @return bool Vrai si la suppression a réussi.
     */
    public function delete(int $id): bool
    {
        return $this->hobbies->delete($id);
    }

    /**
     * Compte le nombre de loisirs.
     *
     * @return int
     */
    public function count(): int
    {
        return $this->hobbies->count();
    }

    /**
     * Convertit une valeur de formulaire en identifiant optionnel.
     *
     * @param string $value Valeur brute.
     *
     * @return int|null
     */
    private function parseOptionalId(string $value): ?int
    {
        $value = trim($value);

        return ($value === '' || $value === '0' || !is_numeric($value)) ? null : (int) $value;
    }
}
