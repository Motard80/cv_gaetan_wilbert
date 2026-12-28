<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : CategoryService.php
 *  Rôle     : Logique métier des catégories et sous-catégories.
 *  Couche   : Services
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le service applique les règles métier : validation des champs, cohérence
 *  parent/enfant (une sous-catégorie partage le module de sa catégorie racine),
 *  unicité des libellés et interdiction de suppression lorsqu'elles sont
 *  utilisées par des compétences, des loisirs, des formations ou d'autres
 *  sous-catégories.
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Repositories\CategoryRepository;
use App\Utils\Sanitizer;

/**
 * Orchestre la gestion des catégories et sous-catégories partagées.
 */
final class CategoryService
{
    /**
     * Modules autorisés pour une catégorie.
     *
     * @var array<int, string>
     */
    public const TYPES = ['competence', 'loisir', 'formation'];

    /**
     * @param CategoryRepository $categories Dépôt des catégories.
     */
    public function __construct(
        private readonly CategoryRepository $categories,
    ) {
    }

    /**
     * Retourne l'arborescence d'un module (racines et leurs sous-catégories).
     *
     * @param string $type Module concerné.
     *
     * @return array<int, array{category: Category, children: array<int, Category>}>
     */
    public function tree(string $type): array
    {
        $roots = $this->categories->roots($type);
        $tree  = [];

        foreach ($roots as $root) {
            $tree[] = [
                'category' => $root,
                'children' => $root->getId() !== null ? $this->categories->children($root->getId()) : [],
            ];
        }

        return $tree;
    }

    /**
     * Retourne toutes les catégories d'un module (racines et sous-catégories).
     *
     * @param string $type Module concerné.
     *
     * @return array<int, Category>
     */
    public function byType(string $type): array
    {
        return $this->categories->byType($type);
    }

    /**
     * Retourne les catégories racines d'un module.
     *
     * @param string $type Module concerné.
     *
     * @return array<int, Category>
     */
    public function roots(string $type): array
    {
        return $this->categories->roots($type);
    }

    /**
     * Retourne les sous-catégories d'une catégorie racine.
     *
     * @param int $parentId Identifiant de la catégorie racine.
     *
     * @return array<int, Category>
     */
    public function children(int $parentId): array
    {
        return $this->categories->children($parentId);
    }

    /**
     * Retourne une catégorie par son identifiant.
     *
     * @param int $id Identifiant.
     *
     * @return Category|null
     */
    public function find(int $id): ?Category
    {
        return $this->categories->find($id);
    }

    /**
     * Crée ou met à jour une catégorie / sous-catégorie.
     *
     * @param int|null             $id   Identifiant (null pour une création).
     * @param array<string, mixed> $data Données brutes du formulaire.
     *
     * @return array{success: bool, errors: array<string, string>, id: int|null}
     */
    public function save(?int $id, array $data): array
    {
        $nom         = Sanitizer::text((string) ($data['nom'] ?? ''));
        $type        = Sanitizer::text((string) ($data['type'] ?? ''));
        $parentId    = $this->parseParent((string) ($data['parent_id'] ?? ''));
        $description = Sanitizer::text((string) ($data['description'] ?? ''));
        $icon        = Sanitizer::text((string) ($data['icon'] ?? ''));
        $position    = $this->parsePosition($data['position'] ?? null);

        $errors = [];

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $errors['nom'] = 'Le libellé doit comporter entre 2 et 100 caractères.';
        }

        if (!in_array($type, self::TYPES, true)) {
            $errors['type'] = 'Le module sélectionné est invalide.';
        }

        if (mb_strlen($description) > 500) {
            $errors['description'] = 'La description ne peut dépasser 500 caractères.';
        }

        // L'icône est un libellé court (emoji ou symbole) : quelques caractères
        // au plus, afin de ne jamais déformer la mise en page.
        if (mb_strlen($icon) > 8) {
            $errors['icon'] = 'L’icône doit rester un symbole court (8 caractères maximum).';
        }

        // Contrôle du parent éventuel : il doit exister, être une racine et
        // relever du même module.
        if ($parentId !== null) {
            $parent = $this->categories->find($parentId);

            if ($parent === null) {
                $errors['parent_id'] = 'La catégorie parente sélectionnée est introuvable.';
            } elseif (!$parent->isRoot()) {
                $errors['parent_id'] = 'Une sous-catégorie ne peut pas dépendre d’une sous-catégorie.';
            } elseif ($type !== '' && $parent->getType() !== $type) {
                $errors['parent_id'] = 'La catégorie parente n’appartient pas au même module.';
            } elseif ($id !== null && $parent->getId() === $id) {
                $errors['parent_id'] = 'Une catégorie ne peut pas être sa propre parente.';
            }
        }

        // Unicité du libellé dans la même portée (racines par type, enfants par parent).
        if ($errors === [] && $nom !== '' && in_array($type, self::TYPES, true)) {
            if ($this->categories->existsSibling($nom, $type, $parentId, $id)) {
                $errors['nom'] = 'Ce libellé est déjà utilisé à ce niveau.';
            }
        }

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors, 'id' => $id];
        }

        if ($id === null) {
            $position = $position ?? $this->categories->nextPosition($type, $parentId);
            $newId    = $this->categories->create($nom, $type, $parentId, $position, $description, $icon);

            return ['success' => true, 'errors' => [], 'id' => $newId];
        }

        $existing = $this->categories->find($id);
        $position = $position ?? ($existing !== null ? $existing->getPosition() : 0);
        $this->categories->update($id, $nom, $type, $parentId, $position, $description, $icon);

        return ['success' => true, 'errors' => [], 'id' => $id];
    }

    /**
     * Supprime une catégorie si elle n'est pas utilisée.
     *
     * @param int $id Identifiant.
     *
     * @return array{success: bool, errors: array<string, string>, blockers: array<int, string>}
     */
    public function delete(int $id): array
    {
        $category = $this->categories->find($id);

        if ($category === null) {
            return ['success' => false, 'errors' => ['id' => 'Catégorie introuvable.'], 'blockers' => []];
        }

        $blockers = $this->blockers($id);

        if ($blockers !== []) {
            return [
                'success'  => false,
                'errors'   => ['id' => 'Suppression impossible : cette catégorie est encore utilisée.'],
                'blockers' => $blockers,
            ];
        }

        $this->categories->delete($id);

        return ['success' => true, 'errors' => [], 'blockers' => []];
    }

    /**
     * Liste les éléments qui empêchent la suppression d'une catégorie.
     *
     * @param int $id Identifiant.
     *
     * @return array<int, string> Description des dépendances (vide si aucune).
     */
    public function blockers(int $id): array
    {
        $blockers = [];

        $children = $this->categories->countChildren($id);
        if ($children > 0) {
            $blockers[] = sprintf('%d sous-catégorie(s) rattachée(s)', $children);
        }

        $skills = $this->categories->countSkills($id);
        if ($skills > 0) {
            $blockers[] = sprintf('%d compétence(s) rattachée(s)', $skills);
        }

        $hobbies = $this->categories->countHobbies($id);
        if ($hobbies > 0) {
            $blockers[] = sprintf('%d loisir(s) rattaché(s)', $hobbies);
        }

        $formations = $this->categories->countEducation($id);
        if ($formations > 0) {
            $blockers[] = sprintf('%d formation(s) rattachée(s)', $formations);
        }

        return $blockers;
    }

    /**
     * Remonte une catégorie d'un rang dans l'ordre d'affichage.
     *
     * @param int $id Identifiant.
     *
     * @return bool Vrai si le déplacement a eu lieu (faux si déjà en tête).
     */
    public function moveUp(int $id): bool
    {
        return $this->categories->moveUp($id);
    }

    /**
     * Descend une catégorie d'un rang dans l'ordre d'affichage.
     *
     * @param int $id Identifiant.
     *
     * @return bool Vrai si le déplacement a eu lieu (faux si déjà en fin).
     */
    public function moveDown(int $id): bool
    {
        return $this->categories->moveDown($id);
    }

    /**
     * Convertit une valeur de position en entier positif ou null.
     *
     * @param mixed $value Valeur brute (chaîne, entier ou null).
     *
     * @return int|null Position normalisée, ou null si non renseignée.
     */
    private function parsePosition(mixed $value): ?int
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }

        $position = (int) $value;

        return $position < 0 ? 0 : $position;
    }

    /**
     * Convertit la valeur de parent en identifiant ou null.
     *
     * @param string $value Valeur brute.
     *
     * @return int|null
     */
    private function parseParent(string $value): ?int
    {
        $value = trim($value);

        return ($value === '' || $value === '0' || !is_numeric($value)) ? null : (int) $value;
    }
}
