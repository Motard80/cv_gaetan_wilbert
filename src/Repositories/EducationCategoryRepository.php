<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : EducationCategoryRepository.php
 *  Rôle     : Dépôt des associations entre formations et catégories (table
 *             pivot « education_category »).
 *  Couche   : Repositories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Une formation peut être rattachée à plusieurs catégories et sous-catégories
 *  (relation plusieurs-à-plusieurs). Ce dépôt gère uniquement ces liens :
 *    - la synchronisation (remplacement complet) des associations d'une
 *      formation ;
 *    - la lecture des identifiants de catégories d'une ou de toutes les
 *      formations (pour éviter toute requête en boucle dans les vues) ;
 *    - les comptages utilisés par la navigation et la suppression protégée.
 *
 *  La clé primaire composite de la table interdit d'enregistrer deux fois la
 *  même association : les doublons sont écartés avant insertion.
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Core\AbstractModel;

/**
 * Accès aux données des associations formations ↔ catégories.
 */
final class EducationCategoryRepository extends AbstractPdoRepository
{
    /**
     * {@inheritDoc}
     */
    protected function table(): string
    {
        return 'education_category';
    }

    /**
     * {@inheritDoc}
     *
     * La table pivot ne possède pas d'entité propre : une ligne n'est qu'un
     * lien. La lecture par identifiant n'a donc pas de sens et retourne
     * toujours null ; utiliser categoryIds() pour lire les liens d'une formation.
     */
    public function find(int $id): ?AbstractModel
    {
        return null;
    }

    /**
     * Remplace l'ensemble des associations d'une formation.
     *
     * Les identifiants sont nettoyés (déduplication, valeurs positives) puis
     * écrits en une opération : l'ancienne sélection est supprimée et la
     * nouvelle insérée dans une même transaction, ce qui évite tout état
     * intermédiaire incohérent en cas d'échec.
     *
     * @param int                $educationId Identifiant de la formation.
     * @param array<int, mixed>  $categoryIds Identifiants des catégories.
     *
     * @return void
     */
    public function sync(int $educationId, array $categoryIds): void
    {
        $ids = $this->normalize($categoryIds);

        $connection = $this->connection;
        $connection->beginTransaction();

        try {
            $this->execute(
                'DELETE FROM education_category WHERE education_id = :education_id',
                ['education_id' => $educationId]
            );

            foreach ($ids as $categoryId) {
                $this->execute(
                    'INSERT INTO education_category (education_id, category_id)
                     VALUES (:education_id, :category_id)',
                    ['education_id' => $educationId, 'category_id' => $categoryId]
                );
            }

            $connection->commit();
        } catch (\Throwable $exception) {
            $connection->rollBack();

            throw $exception;
        }
    }

    /**
     * Retourne les identifiants de catégories associés à une formation.
     *
     * @param int $educationId Identifiant de la formation.
     *
     * @return array<int, int>
     */
    public function categoryIds(int $educationId): array
    {
        $rows = $this->rows(
            'SELECT category_id FROM education_category
              WHERE education_id = :education_id
              ORDER BY category_id ASC',
            ['education_id' => $educationId]
        );

        return array_map(static fn (array $row): int => (int) $row['category_id'], $rows);
    }

    /**
     * Retourne les associations de toutes les formations, indexées par formation.
     *
     * Permet d'afficher les catégories de chaque ligne d'une liste sans requête
     * supplémentaire (une seule requête pour l'ensemble de la page).
     *
     * @return array<int, array<int, int>> formation => identifiants de catégories.
     */
    public function categoryIdsForAll(): array
    {
        $rows = $this->rows(
            'SELECT education_id, category_id FROM education_category
              ORDER BY education_id ASC, category_id ASC'
        );

        $map = [];

        foreach ($rows as $row) {
            $map[(int) $row['education_id']][] = (int) $row['category_id'];
        }

        return $map;
    }

    /**
     * Compte, pour chaque catégorie de formations, les formations rattachées à
     * elle-même ou à l'une de ses sous-catégories directes.
     *
     * Une seule requête suffit à alimenter toute l'arborescence de navigation,
     * ce qui garantit des performances stables même avec un grand nombre de
     * catégories. Les formations rattachées à la fois à la catégorie et à une
     * sous-catégorie ne sont comptées qu'une fois (COUNT DISTINCT).
     *
     * @return array<int, int> catégorie => nombre de formations.
     */
    public function countsWithChildren(): array
    {
        $rows = $this->rows(
            'SELECT c.id AS category_id, COUNT(DISTINCT ec.education_id) AS total
               FROM categories c
               LEFT JOIN categories cc ON cc.parent_id = c.id
               LEFT JOIN education_category ec
                      ON ec.category_id = c.id OR ec.category_id = cc.id
              WHERE c.type = :type
              GROUP BY c.id',
            ['type' => 'formation']
        );

        $map = [];

        foreach ($rows as $row) {
            $map[(int) $row['category_id']] = (int) $row['total'];
        }

        return $map;
    }

    /**
     * Normalise une liste d'identifiants (positifs, uniques, réindexés).
     *
     * @param array<int, mixed> $ids Identifiants bruts.
     *
     * @return array<int, int>
     */
    private function normalize(array $ids): array
    {
        $clean = [];

        foreach ($ids as $id) {
            $value = (int) $id;

            if ($value > 0 && !in_array($value, $clean, true)) {
                $clean[] = $value;
            }
        }

        return $clean;
    }
}
