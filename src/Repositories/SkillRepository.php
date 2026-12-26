<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : SkillRepository.php
 *  Rôle     : Dépôt des compétences (base de données).
 *  Couche   : Repositories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Chaque lecture joint la catégorie et la sous-catégorie afin d'exposer leurs
 *  libellés sans requête supplémentaire. La recherche, le filtrage et le tri
 *  s'appuient exclusivement sur des requêtes préparées ; la colonne de tri est
 *  choisie dans une liste blanche, ce qui interdit toute injection SQL via ce
 *  paramètre.
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Skill;

/**
 * Accès aux données des compétences.
 */
final class SkillRepository extends AbstractPdoRepository
{
    /**
     * Colonnes de tri autorisées (clé logique => expression SQL).
     *
     * @var array<string, string>
     */
    private const SORTABLE = [
        'nom'       => 's.nom',
        'niveau'    => 's.niveau',
        'categorie' => 'c1.nom',
        'position'  => 's.position',
    ];

    /**
     * {@inheritDoc}
     */
    protected function table(): string
    {
        return 'skills';
    }

    /**
     * {@inheritDoc}
     */
    public function find(int $id): ?Skill
    {
        $row = $this->row($this->selectClause() . ' WHERE s.id = :id', ['id' => $id]);

        return $row === null ? null : Skill::fromArray($row);
    }

    /**
     * Retourne les compétences selon des critères de recherche/filtrage/tri.
     *
     * @param array{q?: string, categorie_id?: int|null, sous_categorie_id?: int|null,
     *              niveau?: int|null, sort?: string, dir?: string} $criteria Critères.
     *
     * @return array<int, Skill>
     */
    public function search(array $criteria = []): array
    {
        [$where, $params] = $this->buildFilters($criteria);
        $order            = $this->buildOrder($criteria);

        return $this->map($this->rows($this->selectClause() . $where . $order, $params));
    }

    /**
     * Crée une compétence.
     *
     * @param string      $nom             Nom.
     * @param int         $niveau          Niveau (1 à 5).
     * @param string|null $info            Informations complémentaires.
     * @param int         $categorieId     Catégorie.
     * @param int|null    $sousCategorieId Sous-catégorie.
     *
     * @return int Identifiant créé.
     */
    public function create(string $nom, int $niveau, ?string $info, int $categorieId, ?int $sousCategorieId): int
    {
        return $this->insertRow(
            'INSERT INTO skills (nom, niveau, info, categorie_id, sous_categorie_id, position, created_at, updated_at)
             VALUES (:nom, :niveau, :info, :categorie_id, :sous_categorie_id, :position, :created_at, :updated_at)',
            [
                'nom'               => $nom,
                'niveau'            => $niveau,
                'info'              => $info,
                'categorie_id'      => $categorieId,
                'sous_categorie_id' => $sousCategorieId,
                'position'          => $niveau,
                'created_at'        => $this->now(),
                'updated_at'        => $this->now(),
            ]
        );
    }

    /**
     * Met à jour une compétence.
     *
     * @param int         $id              Identifiant.
     * @param string      $nom             Nom.
     * @param int         $niveau          Niveau (1 à 5).
     * @param string|null $info            Informations complémentaires.
     * @param int         $categorieId     Catégorie.
     * @param int|null    $sousCategorieId Sous-catégorie.
     *
     * @return bool Vrai si la ligne a été modifiée.
     */
    public function update(int $id, string $nom, int $niveau, ?string $info, int $categorieId, ?int $sousCategorieId): bool
    {
        $statement = $this->execute(
            'UPDATE skills
                SET nom = :nom, niveau = :niveau, info = :info,
                    categorie_id = :categorie_id, sous_categorie_id = :sous_categorie_id,
                    updated_at = :updated_at
              WHERE id = :id',
            [
                'id'                => $id,
                'nom'               => $nom,
                'niveau'            => $niveau,
                'info'              => $info,
                'categorie_id'      => $categorieId,
                'sous_categorie_id' => $sousCategorieId,
                'updated_at'        => $this->now(),
            ]
        );

        return $statement->rowCount() > 0;
    }

    /**
     * Clause SELECT commune (compétence + libellés des catégories).
     *
     * @return string
     */
    private function selectClause(): string
    {
        return 'SELECT s.*, c1.nom AS categorie_nom, c2.nom AS sous_categorie_nom
                  FROM skills s
                  LEFT JOIN categories c1 ON c1.id = s.categorie_id
                  LEFT JOIN categories c2 ON c2.id = s.sous_categorie_id';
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
            // Recherche insensible à la casse sur tous les champs textuels.
            $conditions[]   = '(s.nom LIKE :q OR s.info LIKE :q OR c1.nom LIKE :q OR c2.nom LIKE :q)';
            $params['q']    = '%' . $query . '%';
        }

        if (!empty($criteria['categorie_id'])) {
            $conditions[]              = 's.categorie_id = :categorie_id';
            $params['categorie_id']    = (int) $criteria['categorie_id'];
        }

        if (!empty($criteria['sous_categorie_id'])) {
            $conditions[]               = 's.sous_categorie_id = :sous_categorie_id';
            $params['sous_categorie_id'] = (int) $criteria['sous_categorie_id'];
        }

        if (!empty($criteria['niveau'])) {
            $conditions[]        = 's.niveau = :niveau';
            $params['niveau']    = (int) $criteria['niveau'];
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

        return sprintf(' ORDER BY %s %s, s.nom ASC', $column, $dir);
    }

    /**
     * Convertit des lignes brutes en entités Skill.
     *
     * @param array<int, array<string, mixed>> $rows Lignes issues de la base.
     *
     * @return array<int, Skill>
     */
    private function map(array $rows): array
    {
        return array_map(
            static fn (array $row): Skill => Skill::fromArray($row),
            $rows
        );
    }
}
