<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : ProjectRepository.php
 *  Rôle     : Dépôt des projets (base de données).
 *  Couche   : Repositories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  La recherche couvre le nom, la description, les technologies et le lien ; le
 *  tri s'appuie sur une liste blanche. Les technologies sont stockées comme un
 *  texte (une par ligne) puis restituées sous forme de tableau par l'entité.
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Project;

/**
 * Accès aux données des projets.
 */
final class ProjectRepository extends AbstractPdoRepository
{
    /**
     * Colonnes de tri autorisées (clé logique => expression SQL).
     *
     * @var array<string, string>
     */
    private const SORTABLE = [
        'nom'      => 'nom',
        'position' => 'position',
    ];

    /**
     * {@inheritDoc}
     */
    protected function table(): string
    {
        return 'projects';
    }

    /**
     * {@inheritDoc}
     */
    public function find(int $id): ?Project
    {
        $row = $this->row('SELECT * FROM projects WHERE id = :id', ['id' => $id]);

        return $row === null ? null : $this->hydrate($row);
    }

    /**
     * Retourne les projets selon des critères de recherche/tri.
     *
     * @param array{q?: string, sort?: string, dir?: string} $criteria Critères.
     *
     * @return array<int, Project>
     */
    public function search(array $criteria = []): array
    {
        [$where, $params] = $this->buildFilters($criteria);
        $order            = $this->buildOrder($criteria);

        return array_map(
            fn (array $row): Project => $this->hydrate($row),
            $this->rows('SELECT * FROM projects' . $where . $order, $params)
        );
    }

    /**
     * Crée un projet.
     *
     * @param string $nom          Nom du projet.
     * @param string $description  Description.
     * @param string $technologies Technologies (une par ligne).
     * @param string $lien         Lien vers le projet.
     *
     * @return int Identifiant créé.
     */
    public function create(string $nom, string $description, string $technologies, string $lien): int
    {
        return $this->insertRow(
            'INSERT INTO projects (nom, description, technologies, lien, position, created_at, updated_at)
             VALUES (:nom, :description, :technologies, :lien, :position, :created_at, :updated_at)',
            [
                'nom'          => $nom,
                'description'  => $description,
                'technologies' => $technologies,
                'lien'         => $lien,
                'position'     => 0,
                'created_at'   => $this->now(),
                'updated_at'   => $this->now(),
            ]
        );
    }

    /**
     * Met à jour un projet.
     *
     * @param int    $id           Identifiant.
     * @param string $nom          Nom du projet.
     * @param string $description  Description.
     * @param string $technologies Technologies (une par ligne).
     * @param string $lien         Lien vers le projet.
     *
     * @return bool Vrai si la ligne a été modifiée.
     */
    public function update(int $id, string $nom, string $description, string $technologies, string $lien): bool
    {
        $statement = $this->execute(
            'UPDATE projects
                SET nom = :nom, description = :description, technologies = :technologies,
                    lien = :lien, updated_at = :updated_at
              WHERE id = :id',
            [
                'id'           => $id,
                'nom'          => $nom,
                'description'  => $description,
                'technologies' => $technologies,
                'lien'         => $lien,
                'updated_at'   => $this->now(),
            ]
        );

        return $statement->rowCount() > 0;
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
        $query = trim((string) ($criteria['q'] ?? ''));

        if ($query === '') {
            return ['', []];
        }

        // Un marqueur distinct par colonne : MySQL (requêtes préparées natives)
        // n'autorise pas la réutilisation d'un même marqueur.
        return [
            ' WHERE (nom LIKE :q_like_0 OR description LIKE :q_like_1 OR technologies LIKE :q_like_2 OR lien LIKE :q_like_3)',
            [
                'q_like_0' => '%' . $query . '%',
                'q_like_1' => '%' . $query . '%',
                'q_like_2' => '%' . $query . '%',
                'q_like_3' => '%' . $query . '%',
            ],
        ];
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
        $column = self::SORTABLE[(string) ($criteria['sort'] ?? 'position')] ?? 'position';
        $dir    = strtolower((string) ($criteria['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';

        return sprintf(' ORDER BY %s %s, id ASC', $column, $dir);
    }

    /**
     * Transforme une ligne brute en entité Project.
     *
     * @param array<string, mixed> $row Ligne issue de la base.
     *
     * @return Project
     */
    private function hydrate(array $row): Project
    {
        $lines = preg_split('/\r\n|\r|\n/', (string) ($row['technologies'] ?? '')) ?: [];

        $row['technologies'] = array_values(array_filter(
            array_map('trim', $lines),
            static fn (string $line): bool => $line !== ''
        ));

        return Project::fromArray($row);
    }
}
