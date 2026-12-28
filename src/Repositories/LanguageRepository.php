<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : LanguageRepository.php
 *  Rôle     : Dépôt des langues (base de données).
 *  Couche   : Repositories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  La recherche couvre le nom et le niveau ; le tri s'appuie sur une liste
 *  blanche. Toutes les requêtes passent par des requêtes préparées.
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Language;

/**
 * Accès aux données des langues.
 */
final class LanguageRepository extends AbstractPdoRepository
{
    /**
     * Colonnes de tri autorisées (clé logique => expression SQL).
     *
     * @var array<string, string>
     */
    private const SORTABLE = [
        'nom'      => 'nom',
        'niveau'   => 'niveau',
        'position' => 'position',
    ];

    /**
     * {@inheritDoc}
     */
    protected function table(): string
    {
        return 'languages';
    }

    /**
     * {@inheritDoc}
     */
    public function find(int $id): ?Language
    {
        $row = $this->row('SELECT * FROM languages WHERE id = :id', ['id' => $id]);

        return $row === null ? null : Language::fromArray($row);
    }

    /**
     * Retourne les langues selon des critères de recherche/tri.
     *
     * @param array{q?: string, sort?: string, dir?: string} $criteria Critères.
     *
     * @return array<int, Language>
     */
    public function search(array $criteria = []): array
    {
        [$where, $params] = $this->buildFilters($criteria);
        $order            = $this->buildOrder($criteria);

        return array_map(
            static fn (array $row): Language => Language::fromArray($row),
            $this->rows('SELECT * FROM languages' . $where . $order, $params)
        );
    }

    /**
     * Crée une langue.
     *
     * @param string $nom    Nom de la langue.
     * @param string $niveau Niveau de maîtrise.
     *
     * @return int Identifiant créé.
     */
    public function create(string $nom, string $niveau): int
    {
        return $this->insertRow(
            'INSERT INTO languages (nom, niveau, position, created_at, updated_at)
             VALUES (:nom, :niveau, :position, :created_at, :updated_at)',
            [
                'nom'        => $nom,
                'niveau'     => $niveau,
                'position'   => 0,
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            ]
        );
    }

    /**
     * Met à jour une langue.
     *
     * @param int    $id     Identifiant.
     * @param string $nom    Nom de la langue.
     * @param string $niveau Niveau de maîtrise.
     *
     * @return bool Vrai si la ligne a été modifiée.
     */
    public function update(int $id, string $nom, string $niveau): bool
    {
        $statement = $this->execute(
            'UPDATE languages
                SET nom = :nom, niveau = :niveau, updated_at = :updated_at
              WHERE id = :id',
            [
                'id'         => $id,
                'nom'        => $nom,
                'niveau'     => $niveau,
                'updated_at' => $this->now(),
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
            ' WHERE (nom LIKE :q_like_0 OR niveau LIKE :q_like_1)',
            [
                'q_like_0' => '%' . $query . '%',
                'q_like_1' => '%' . $query . '%',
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
}
