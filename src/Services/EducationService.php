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
 *  une période (dates libres), une liste de détails (une puce par ligne) et un
 *  ensemble de catégories / sous-catégories de rattachement (relation
 *  plusieurs-à-plusieurs). Le service valide les champs obligatoires et la
 *  cohérence des associations avant toute écriture, puis délègue la persistance
 *  aux dépôts.
 *
 *  Règle du statut : lorsque la case « en cours » est cochée, la date de fin est
 *  désactivée côté interface et forcée à vide en base, comme pour les
 *  expériences professionnelles.
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\Education;
use App\Repositories\CategoryRepository;
use App\Repositories\EducationCategoryRepository;
use App\Repositories\EducationRepository;
use App\Utils\Sanitizer;

/**
 * Orchestre la gestion des formations.
 */
final class EducationService
{
    /**
     * @param EducationRepository         $education    Dépôt des formations.
     * @param EducationCategoryRepository $associations Dépôt des associations de catégories.
     * @param CategoryRepository          $categories   Dépôt des catégories.
     */
    public function __construct(
        private readonly EducationRepository $education,
        private readonly EducationCategoryRepository $associations,
        private readonly CategoryRepository $categories,
    ) {
    }

    /**
     * Retourne les formations selon des critères de recherche/tri/filtrage.
     *
     * @param array<string, mixed> $criteria Critères.
     *
     * @return array<int, Education>
     */
    public function list(array $criteria = []): array
    {
        return $this->education->search($this->resolveCategoryFilter($criteria));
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
        $icon          = Sanitizer::text((string) ($data['icon'] ?? ''));
        $enCours       = $this->toBool($data['en_cours'] ?? false);
        $categoryIds   = $this->parseIds($data['categorie_ids'] ?? []);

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

        if (mb_strlen($icon) > 8) {
            $errors['icon'] = 'L’icône doit rester un symbole court (8 caractères maximum).';
        }

        // Chaque catégorie rattachée doit exister et relever du module
        // « formation » : les associations invalides sont rejetées.
        foreach ($categoryIds as $categoryId) {
            $category = $this->categories->find($categoryId);

            if ($category === null || $category->getType() !== 'formation') {
                $errors['categorie_ids'] = 'Une ou plusieurs catégories sélectionnées sont invalides.';

                break;
            }
        }

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        if ($id === null) {
            $educationId = $this->education->create($diplome, $etablissement, $localisation, $dateDebut, $dateFin, $enCours, $niveau, $description, $icon);
        } else {
            $educationId = $id;
            $this->education->update($id, $diplome, $etablissement, $localisation, $dateDebut, $dateFin, $enCours, $niveau, $description, $icon);
        }

        // Les associations sont remplacées par la sélection courante.
        $this->associations->sync($educationId, $categoryIds);

        return ['success' => true, 'errors' => []];
    }

    /**
     * Supprime une formation.
     *
     * Les associations de catégories sont retirées automatiquement par la
     * contrainte de clé étrangère (ON DELETE CASCADE).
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
     * Retourne les identifiants des catégories rattachées à une formation.
     *
     * @param int $educationId Identifiant de la formation.
     *
     * @return array<int, int>
     */
    public function selectedCategoryIds(int $educationId): array
    {
        return $this->associations->categoryIds($educationId);
    }

    /**
     * Retourne les catégories rattachées à chaque formation d'une liste.
     *
     * Une seule requête alimente l'ensemble de la liste : les catégories de
     * toutes les formations sont résolues en mémoire, sans requête en boucle.
     *
     * @param array<int, Education> $formations Formations affichées.
     *
     * @return array<int, array<int, Category>> formation => catégories.
     */
    public function categoriesByEducation(array $formations): array
    {
        $links = $this->associations->categoryIdsForAll();
        $index = [];

        foreach ($this->categories->byType('formation') as $category) {
            $index[(int) $category->getId()] = $category;
        }

        $result = [];

        foreach ($formations as $formation) {
            $educationId = (int) $formation->getId();
            $resolved    = [];

            foreach ($links[$educationId] ?? [] as $categoryId) {
                if (isset($index[$categoryId])) {
                    $resolved[] = $index[$categoryId];
                }
            }

            $result[$educationId] = $resolved;
        }

        return $result;
    }

    /**
     * Construit l'arborescence de navigation des catégories de formations.
     *
     * Chaque nœud expose la catégorie et le nombre de formations rattachées
     * (les sous-catégories sont incluses dans le compteur d'une racine). Une
     * seule requête agrégée alimente l'ensemble de l'arborescence.
     *
     * @return array<int, array{category: Category, count: int, children: array<int, array{category: Category, count: int}>}>
     */
    public function navigationTree(): array
    {
        $counts = $this->associations->countsWithChildren();
        $tree   = [];

        foreach ($this->categories->roots('formation') as $root) {
            $rootId   = (int) $root->getId();
            $children = [];

            foreach ($this->categories->children($rootId) as $child) {
                $childId    = (int) $child->getId();
                $children[] = [
                    'category' => $child,
                    'count'    => $counts[$childId] ?? 0,
                ];
            }

            $tree[] = [
                'category' => $root,
                'count'    => $counts[$rootId] ?? 0,
                'children' => $children,
            ];
        }

        return $tree;
    }

    /**
     * Résout le filtre de catégorie : une racine est élargie à ses enfants.
     *
     * Le critère « categorie_id » est traduit en une liste d'identifiants
     * (« categorie_ids ») acceptée par le dépôt. Lorsque la catégorie désignée
     * est une racine, ses sous-catégories sont incluses : parcourir une famille
     * affiche donc aussi les formations rattachées à ses sous-catégories.
     *
     * @param array<string, mixed> $criteria Critères d'origine.
     *
     * @return array<string, mixed> Critères enrichis.
     */
    private function resolveCategoryFilter(array $criteria): array
    {
        $categoryId = (int) ($criteria['categorie_id'] ?? 0);

        if ($categoryId <= 0) {
            unset($criteria['categorie_ids']);

            return $criteria;
        }

        $category = $this->categories->find($categoryId);

        if ($category === null || $category->getType() !== 'formation') {
            unset($criteria['categorie_ids']);

            return $criteria;
        }

        $ids = [$categoryId];

        if ($category->isRoot()) {
            foreach ($this->categories->children($categoryId) as $child) {
                $ids[] = (int) $child->getId();
            }
        }

        $criteria['categorie_ids'] = $ids;

        return $criteria;
    }

    /**
     * Nettoie une liste d'identifiants (positifs, uniques, réindexés).
     *
     * @param mixed $value Valeur brute (tableau ou scalaire).
     *
     * @return array<int, int>
     */
    private function parseIds(mixed $value): array
    {
        $values = is_array($value) ? $value : [$value];
        $ids    = [];

        foreach ($values as $item) {
            $id = (int) $item;

            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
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
