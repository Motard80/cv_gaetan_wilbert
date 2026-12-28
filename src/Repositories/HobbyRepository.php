<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : HobbyRepository.php
 *  Rôle     : Dépôt des loisirs (base de données).
 *  Couche   : Repositories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Comme pour les compétences, chaque lecture joint la catégorie et la
 *  sous-catégorie pour exposer leurs libellés. Recherche, filtrage et tri
 *  reposent sur des requêtes préparées et une liste blanche de tri.
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Hobby;

/**
 * Accès aux données des loisirs.
 */
final class HobbyRepository extends AbstractPdoRepository
{
    /**
     * Colonnes de tri autorisées (clé logique => expression SQL).
     *
     * @var array<string, string>
     */
    private const SORTABLE = [
        'nom'       => 'h.nom',
        'categorie' => 'c1.nom',
        'position'  => 'h.position',
    ];

    /**
     * {@inheritDoc}
     */
    protected function table(): string
    {
        return 'hobbies';
    }

    /**
     * {@inheritDoc}
     */
    public function find(int $id): ?Hobby
    {
        $row = $this->row($this->selectClause() . ' WHERE h.id = :id', ['id' => $id]);

        return $row === null ? null : Hobby::fromArray($row);
    }

    /**
     * Retourne les loisirs selon des critères de recherche/filtrage/tri.
     *
     * @param array{q?: string, categorie_id?: int|null, sous_categorie_id?: int|null,
     *              sort?: string, dir?: string} $criteria Critères.
     *
     * @return array<int, Hobby>
     */
    public function search(array $criteria = []): array
    {
        [$where, $params] = $this->buildFilters($criteria);
        $order            = $this->buildOrder($criteria);

        return $this->map($this->rows($this->selectClause() . $where . $order, $params));
    }

    /**
     * Crée un loisir.
     *
     * @param string      $nom             Nom du loisir.
     * @param string|null $description     Description.
     * @param int         $categorieId     Catégorie.
     * @param int|null    $sousCategorieId Sous-catégorie.
     *
     * @return int Identifiant créé.
     */
    public function create(string $nom, ?string $description, int $categorieId, ?int $sousCategorieId): int
    {
        return $this->insertRow(
            'INSERT INTO hobbies (nom, description, categorie_id, sous_categorie_id, position, created_at, updated_at)
             VALUES (:nom, :description, :categorie_id, :sous_categorie_id, :position, :created_at, :updated_at)',
            [
                'nom'               => $nom,
                'description'       => $description,
                'categorie_id'      => $categorieId,
                'sous_categorie_id' => $sousCategorieId,
                'position'          => 0,
                'created_at'        => $this->now(),
                'updated_at'        => $this->now(),
            ]
        );
    }

    /**
     * Met à jour un loisir.
     *
     * @param int         $id              Identifiant.
     * @param string      $nom             Nom du loisir.
     * @param string|null $description     Description.
     * @param int         $categorieId     Catégorie.
     * @param int|null    $sousCategorieId Sous-catégorie.
     *
     * @return bool Vrai si la ligne a été modifiée.
     */
    public function update(int $id, string $nom, ?string $description, int $categorieId, ?int $sousCategorieId): bool
    {
        $statement = $this->execute(
            'UPDATE hobbies
                SET nom = :nom, description = :description,
                    categorie_id = :categorie_id, sous_categorie_id = :sous_categorie_id,
                    updated_at = :updated_at
              WHERE id = :id',
            [
                'id'                => $id,
                'nom'               => $nom,
                'description'       => $description,
                'categorie_id'      => $categorieId,
                'sous_categorie_id' => $sousCategorieId,
                'updated_at'        => $this->now(),
            ]
        );

        return $statement->rowCount() > 0;
    }

    /**
     * Clause SELECT commune (loisir + libellés des catégories).
     *
     * @return string
     */
    private function selectClause(): string
    {
        return 'SELECT h.*, c1.nom AS categorie_nom, c2.nom AS sous_categorie_nom
                  FROM hobbies h
                  LEFT JOIN categories c1 ON c1.id = h.categorie_id
                  LEFT JOIN categories c2 ON c2.id = h.sous_categorie_id';
    }

    /**
     * Construit la clause WHERE et les paramètres liés.
     *
     * @param array<string, mixed> $criteria Critères de filtrage.
     *
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilters(array $criteria): array
    {
        $conditions = [];
        $params     = [];

        $query = trim((string) ($criteria['q'] ?? ''));
        if ($query !== '') {
            // Un marqueur distinct par colonne : MySQL (requêtes préparées
            // natives) n'autorise pas la réutilisation d'un même marqueur.
            $like    = '%' . $query . '%';
            $columns = ['h.nom', 'h.description', 'c1.nom', 'c2.nom'];
            $parts   = [];

            foreach ($columns as $index => $column) {
                $placeholder          = 'q_like_' . $index;
                $parts[]              = $column . ' LIKE :' . $placeholder;
                $params[$placeholder] = $like;
            }

            $conditions[] = '(' . implode(' OR ', $parts) . ')';
        }

        if (!empty($criteria['categorie_id'])) {
            $conditions[]           = 'h.categorie_id = :categorie_id';
            $params['categorie_id'] = (int) $criteria['categorie_id'];
        }

        if (!empty($criteria['sous_categorie_id'])) {
            $conditions[]                = 'h.sous_categorie_id = :sous_categorie_id';
            $params['sous_categorie_id'] = (int) $criteria['sous_categorie_id'];
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return [$where, $params];
    }

    /**
     * Construit la clause ORDER BY à partir d'une liste blanche.
     *
     * @param array<string, mixed> $criteria Critères de tri.
     *
     * @return string
     */
    private function buildOrder(array $criteria): string
    {
        $column = self::SORTABLE[(string) ($criteria['sort'] ?? 'categorie')] ?? 'c1.nom';
        $dir    = strtolower((string) ($criteria['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';

        return sprintf(' ORDER BY %s %s, h.nom ASC', $column, $dir);
    }

    /**
     * Convertit des lignes brutes en entités Hobby.
     *
     * @param array<int, array<string, mixed>> $rows Lignes issues de la base.
     *
     * @return array<int, Hobby>
     */
    private function map(array $rows): array
    {
        return array_map(
            static fn (array $row): Hobby => Hobby::fromArray($row),
            $rows
        );
    }
}
