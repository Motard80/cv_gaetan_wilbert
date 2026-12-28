<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : CategoryRepository.php
 *  Rôle     : Dépôt des catégories et sous-catégories (base de données).
 *  Couche   : Repositories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le classement par catégorie / sous-catégorie est partagé entre les modules
 *  « compétences » et « loisirs ». Toutes les requêtes sont préparées : aucune
 *  donnée issue de l'utilisateur n'est concaténée dans le SQL.
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Category;

/**
 * Accès aux données des catégories et sous-catégories.
 */
final class CategoryRepository extends AbstractPdoRepository
{
    /**
     * {@inheritDoc}
     */
    protected function table(): string
    {
        return 'categories';
    }

    /**
     * {@inheritDoc}
     */
    public function find(int $id): ?Category
    {
        $row = $this->row('SELECT * FROM categories WHERE id = :id', ['id' => $id]);

        return $row === null ? null : Category::fromArray($row);
    }

    /**
     * Retourne toutes les catégories (racines puis sous-catégories), triées.
     *
     * @return array<int, Category>
     */
    public function all(): array
    {
        return $this->map($this->rows(
            'SELECT * FROM categories ORDER BY type ASC, parent_id ASC, position ASC, nom ASC'
        ));
    }

    /**
     * Retourne les catégories d'un module donné (« competence » ou « loisir »).
     *
     * @param string $type Module concerné.
     *
     * @return array<int, Category>
     */
    public function byType(string $type): array
    {
        return $this->map($this->rows(
            'SELECT * FROM categories WHERE type = :type ORDER BY parent_id ASC, position ASC, nom ASC',
            ['type' => $type]
        ));
    }

    /**
     * Retourne uniquement les catégories de premier niveau d'un module.
     *
     * @param string $type Module concerné.
     *
     * @return array<int, Category>
     */
    public function roots(string $type): array
    {
        return $this->map($this->rows(
            'SELECT * FROM categories
              WHERE type = :type AND parent_id IS NULL
              ORDER BY position ASC, nom ASC',
            ['type' => $type]
        ));
    }

    /**
     * Retourne les sous-catégories d'une catégorie parente.
     *
     * @param int $parentId Identifiant de la catégorie parente.
     *
     * @return array<int, Category>
     */
    public function children(int $parentId): array
    {
        return $this->map($this->rows(
            'SELECT * FROM categories WHERE parent_id = :parent_id ORDER BY position ASC, nom ASC',
            ['parent_id' => $parentId]
        ));
    }

    /**
     * Crée une catégorie ou sous-catégorie.
     *
     * @param string   $nom         Libellé.
     * @param string   $type        Module concerné.
     * @param int|null $parentId    Catégorie parente (null pour une racine).
     * @param int      $position    Ordre d'affichage.
     * @param string   $description Description facultative.
     * @param string   $icon        Icône courte facultative.
     *
     * @return int Identifiant créé.
     */
    public function create(
        string $nom,
        string $type,
        ?int $parentId,
        int $position,
        string $description = '',
        string $icon = '',
    ): int {
        return $this->insertRow(
            'INSERT INTO categories (nom, type, description, icon, parent_id, position, created_at, updated_at)
             VALUES (:nom, :type, :description, :icon, :parent_id, :position, :created_at, :updated_at)',
            [
                'nom'         => $nom,
                'type'        => $type,
                'description' => $description,
                'icon'        => $icon,
                'parent_id'   => $parentId,
                'position'    => $position,
                'created_at'  => $this->now(),
                'updated_at'  => $this->now(),
            ]
        );
    }

    /**
     * Met à jour une catégorie existante.
     *
     * @param int      $id          Identifiant.
     * @param string   $nom         Libellé.
     * @param string   $type        Module concerné.
     * @param int|null $parentId    Catégorie parente.
     * @param int      $position    Ordre d'affichage.
     * @param string   $description Description facultative.
     * @param string   $icon        Icône courte facultative.
     *
     * @return bool Vrai si une ligne a été modifiée.
     */
    public function update(
        int $id,
        string $nom,
        string $type,
        ?int $parentId,
        int $position,
        string $description = '',
        string $icon = '',
    ): bool {
        $statement = $this->execute(
            'UPDATE categories
                SET nom = :nom, type = :type, parent_id = :parent_id,
                    position = :position, description = :description, icon = :icon,
                    updated_at = :updated_at
              WHERE id = :id',
            [
                'id'          => $id,
                'nom'         => $nom,
                'type'        => $type,
                'parent_id'   => $parentId,
                'position'    => $position,
                'description' => $description,
                'icon'        => $icon,
                'updated_at'  => $this->now(),
            ]
        );

        return $statement->rowCount() > 0;
    }

    /**
     * Déplace une catégorie d'un rang vers le haut au sein de sa portée.
     *
     * @param int $id Identifiant.
     *
     * @return bool Vrai si le déplacement a eu lieu (faux si déjà en tête).
     */
    public function moveUp(int $id): bool
    {
        return $this->move($id, -1);
    }

    /**
     * Déplace une catégorie d'un rang vers le bas au sein de sa portée.
     *
     * @param int $id Identifiant.
     *
     * @return bool Vrai si le déplacement a eu lieu (faux si déjà en fin).
     */
    public function moveDown(int $id): bool
    {
        return $this->move($id, 1);
    }

    /**
     * Échange la position d'une catégorie avec son voisin immédiat.
     *
     * La portée distingue les racines (mêmes module et parent nul) des
     * sous-catégories (même parent) : l'ordre reste cohérent au sein de chaque
     * liste. Les deux mises à jour sont atomiques.
     *
     * @param int $id        Identifiant de la catégorie à déplacer.
     * @param int $direction -1 pour monter, +1 pour descendre.
     *
     * @return bool Vrai si l'échange a eu lieu.
     */
    private function move(int $id, int $direction): bool
    {
        $current = $this->row('SELECT id, position, parent_id, type FROM categories WHERE id = :id', ['id' => $id]);

        if ($current === null) {
            return false;
        }

        $position = (int) $current['position'];
        $parentId = $current['parent_id'] !== null ? (int) $current['parent_id'] : null;

        if ($parentId === null) {
            $scope       = 'type = :type AND parent_id IS NULL';
            $scopeParams = ['type' => (string) $current['type']];
        } else {
            $scope       = 'parent_id = :parent_id';
            $scopeParams = ['parent_id' => $parentId];
        }

        $operator = $direction < 0 ? '<' : '>';
        $order    = $direction < 0 ? 'DESC' : 'ASC';

        $neighbor = $this->row(
            sprintf(
                'SELECT id, position FROM categories WHERE %s AND position %s :position ORDER BY position %s, id ASC LIMIT 1',
                $scope,
                $operator,
                $order
            ),
            $scopeParams + ['position' => $position]
        );

        if ($neighbor === null) {
            return false;
        }

        $connection = $this->connection;
        $connection->beginTransaction();

        try {
            $this->execute(
                'UPDATE categories SET position = :position, updated_at = :updated_at WHERE id = :id',
                ['id' => $id, 'position' => (int) $neighbor['position'], 'updated_at' => $this->now()]
            );
            $this->execute(
                'UPDATE categories SET position = :position, updated_at = :updated_at WHERE id = :id',
                ['id' => (int) $neighbor['id'], 'position' => $position, 'updated_at' => $this->now()]
            );

            $connection->commit();
        } catch (\Throwable $exception) {
            $connection->rollBack();

            throw $exception;
        }

        return true;
    }

    /**
     * Indique si une catégorie possède des sous-catégories.
     *
     * @param int $id Identifiant.
     *
     * @return bool
     */
    public function hasChildren(int $id): bool
    {
        return $this->countChildren($id) > 0;
    }

    /**
     * Compte les sous-catégories rattachées à une catégorie.
     *
     * @param int $id Identifiant.
     *
     * @return int
     */
    public function countChildren(int $id): int
    {
        $row = $this->row(
            'SELECT COUNT(*) AS total FROM categories WHERE parent_id = :id',
            ['id' => $id]
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Compte les compétences rattachées (directement ou via sous-catégorie).
     *
     * @param int $id Identifiant de la catégorie.
     *
     * @return int
     */
    public function countSkills(int $id): int
    {
        $row = $this->row(
            'SELECT COUNT(*) AS total FROM skills
              WHERE categorie_id = :categorie_id OR sous_categorie_id = :sous_categorie_id',
            ['categorie_id' => $id, 'sous_categorie_id' => $id]
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Compte les loisirs rattachés (directement ou via sous-catégorie).
     *
     * @param int $id Identifiant de la catégorie.
     *
     * @return int
     */
    public function countHobbies(int $id): int
    {
        $row = $this->row(
            'SELECT COUNT(*) AS total FROM hobbies
              WHERE categorie_id = :categorie_id OR sous_categorie_id = :sous_categorie_id',
            ['categorie_id' => $id, 'sous_categorie_id' => $id]
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Compte les formations rattachées à une catégorie ou une sous-catégorie.
     *
     * Une formation peut être associée à plusieurs catégories (table pivot
     * « education_category ») : le comptage porte sur les associations
     * distinctes afin de ne jamais compter deux fois la même formation.
     *
     * @param int $id Identifiant de la catégorie.
     *
     * @return int
     */
    public function countEducation(int $id): int
    {
        $row = $this->row(
            'SELECT COUNT(DISTINCT education_id) AS total FROM education_category
              WHERE category_id = :id',
            ['id' => $id]
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Indique si le nom est déjà utilisé au sein de la même portée.
     *
     * La portée distingue les racines (unicité par type) et les
     * sous-catégories (unicité par parent).
     *
     * @param string   $nom      Libellé testé.
     * @param string   $type     Module concerné.
     * @param int|null $parentId Catégorie parente.
     * @param int|null $exclude  Identifiant à exclure (cas d'une modification).
     *
     * @return bool
     */
    public function existsSibling(string $nom, string $type, ?int $parentId, ?int $exclude = null): bool
    {
        if ($parentId === null) {
            $sql    = 'SELECT COUNT(*) AS total FROM categories
                        WHERE nom = :nom AND type = :type AND parent_id IS NULL';
            $params = ['nom' => $nom, 'type' => $type];
        } else {
            $sql    = 'SELECT COUNT(*) AS total FROM categories
                        WHERE nom = :nom AND parent_id = :parent_id';
            $params = ['nom' => $nom, 'parent_id' => $parentId];
        }

        if ($exclude !== null) {
            $sql .= ' AND id <> :exclude';
            $params['exclude'] = $exclude;
        }

        $row = $this->row($sql, $params);

        return (int) ($row['total'] ?? 0) > 0;
    }

    /**
     * Calcule la prochaine position libre pour un niveau donné.
     *
     * @param string   $type     Module concerné.
     * @param int|null $parentId Catégorie parente (null pour une racine).
     *
     * @return int
     */
    public function nextPosition(string $type, ?int $parentId): int
    {
        if ($parentId === null) {
            $row = $this->row(
                'SELECT COALESCE(MAX(position), -1) + 1 AS next FROM categories
                  WHERE type = :type AND parent_id IS NULL',
                ['type' => $type]
            );
        } else {
            $row = $this->row(
                'SELECT COALESCE(MAX(position), -1) + 1 AS next FROM categories
                  WHERE parent_id = :parent_id',
                ['parent_id' => $parentId]
            );
        }

        return (int) ($row['next'] ?? 0);
    }

    /**
     * Convertit des lignes brutes en entités Category.
     *
     * @param array<int, array<string, mixed>> $rows Lignes issues de la base.
     *
     * @return array<int, Category>
     */
    private function map(array $rows): array
    {
        return array_map(
            static fn (array $row): Category => Category::fromArray($row),
            $rows
        );
    }
}
