<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : EducationRepository.php
 *  Rôle     : Dépôt des formations (base de données).
 *  Couche   : Repositories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  La recherche couvre l'ensemble des champs textuels et peut être restreinte à
 *  un ou plusieurs niveaux de formation, ainsi qu'au statut (« en cours » ou
 *  terminée) ; le tri s'appuie sur la date de début (ou sur un autre champ de
 *  la liste blanche). La description est stockée comme un texte (une puce par
 *  ligne) puis restituée sous forme de tableau par l'entité Education.
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Education;

/**
 * Accès aux données des formations.
 */
final class EducationRepository extends AbstractPdoRepository
{
    /**
     * Colonnes de tri autorisées (clé logique => expression SQL).
     *
     * @var array<string, string>
     */
    private const SORTABLE = [
        'date_debut'    => 'date_debut',
        'date_fin'      => 'date_fin',
        'diplome'       => 'diplome',
        'etablissement' => 'etablissement',
        'position'      => 'position',
    ];

    /**
     * {@inheritDoc}
     */
    protected function table(): string
    {
        return 'education';
    }

    /**
     * {@inheritDoc}
     */
    public function find(int $id): ?Education
    {
        $row = $this->row('SELECT * FROM education WHERE id = :id', ['id' => $id]);

        return $row === null ? null : $this->hydrate($row);
    }

    /**
     * Retourne les formations selon des critères de recherche/tri/filtrage.
     *
     * @param array{q?: string, niveau?: mixed, en_cours?: mixed, categorie_ids?: mixed,
     *              sort?: string, dir?: string} $criteria Critères.
     *
     * @return array<int, Education>
     */
    public function search(array $criteria = []): array
    {
        [$where, $params] = $this->buildFilters($criteria);
        $order            = $this->buildOrder($criteria);

        return array_map(
            fn (array $row): Education => $this->hydrate($row),
            $this->rows('SELECT * FROM education' . $where . $order, $params)
        );
    }

    /**
     * Crée une formation.
     *
     * @param string $diplome       Intitulé du diplôme.
     * @param string $etablissement Établissement.
     * @param string $localisation  Localisation.
     * @param string $dateDebut     Date de début (texte libre).
     * @param string $dateFin       Date de fin (texte libre).
     * @param bool   $enCours       Formation toujours en cours.
     * @param string $niveau        Niveau de formation (clé de Education::NIVEAUX).
     * @param string $description   Détails (une puce par ligne).
     * @param string $icon          Icône d'affichage (emoji ou symbole court).
     *
     * @return int Identifiant créé.
     */
    public function create(
        string $diplome,
        string $etablissement,
        string $localisation,
        string $dateDebut,
        string $dateFin,
        bool $enCours,
        string $niveau,
        string $description,
        string $icon = '',
    ): int {
        return $this->insertRow(
            'INSERT INTO education
                (diplome, etablissement, localisation, date_debut, date_fin, en_cours, niveau, description, icon, position, created_at, updated_at)
             VALUES
                (:diplome, :etablissement, :localisation, :date_debut, :date_fin, :en_cours, :niveau, :description, :icon, :position, :created_at, :updated_at)',
            [
                'diplome'       => $diplome,
                'etablissement' => $etablissement,
                'localisation'  => $localisation,
                'date_debut'    => $dateDebut,
                'date_fin'      => $dateFin,
                'en_cours'      => $enCours ? 1 : 0,
                'niveau'        => $niveau,
                'description'   => $description,
                'icon'          => $icon,
                'position'      => 0,
                'created_at'    => $this->now(),
                'updated_at'    => $this->now(),
            ]
        );
    }

    /**
     * Met à jour une formation.
     *
     * @param int    $id            Identifiant.
     * @param string $diplome       Intitulé du diplôme.
     * @param string $etablissement Établissement.
     * @param string $localisation  Localisation.
     * @param string $dateDebut     Date de début (texte libre).
     * @param string $dateFin       Date de fin (texte libre).
     * @param bool   $enCours       Formation toujours en cours.
     * @param string $niveau        Niveau de formation (clé de Education::NIVEAUX).
     * @param string $description   Détails (une puce par ligne).
     * @param string $icon          Icône d'affichage (emoji ou symbole court).
     *
     * @return bool Vrai si la ligne a été modifiée.
     */
    public function update(
        int $id,
        string $diplome,
        string $etablissement,
        string $localisation,
        string $dateDebut,
        string $dateFin,
        bool $enCours,
        string $niveau,
        string $description,
        string $icon = '',
    ): bool {
        $statement = $this->execute(
            'UPDATE education
                SET diplome = :diplome, etablissement = :etablissement, localisation = :localisation,
                    date_debut = :date_debut, date_fin = :date_fin, en_cours = :en_cours,
                    niveau = :niveau, description = :description, icon = :icon,
                    updated_at = :updated_at
              WHERE id = :id',
            [
                'id'            => $id,
                'diplome'       => $diplome,
                'etablissement' => $etablissement,
                'localisation'  => $localisation,
                'date_debut'    => $dateDebut,
                'date_fin'      => $dateFin,
                'en_cours'      => $enCours ? 1 : 0,
                'niveau'        => $niveau,
                'description'   => $description,
                'icon'          => $icon,
                'updated_at'    => $this->now(),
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
        $clauses = [];
        $params  = [];

        $query = trim((string) ($criteria['q'] ?? ''));

        if ($query !== '') {
            // Un marqueur distinct par colonne : MySQL (requêtes préparées
            // natives) n'autorise pas la réutilisation d'un même marqueur.
            $like    = '%' . $query . '%';
            $columns = ['diplome', 'etablissement', 'localisation', 'description'];
            $parts   = [];

            foreach ($columns as $index => $column) {
                $placeholder          = 'q_like_' . $index;
                $parts[]              = $column . ' LIKE :' . $placeholder;
                $params[$placeholder] = $like;
            }

            $clauses[] = '(' . implode(' OR ', $parts) . ')';
        }

        // Filtre par niveau : une ou plusieurs valeurs (recherche multi-niveaux).
        $requested = $criteria['niveau'] ?? [];
        $requested = is_array($requested) ? $requested : [$requested];

        $niveaux = array_values(array_unique(array_filter(
            array_map(static fn (mixed $value): string => trim((string) $value), $requested),
            static fn (string $value): bool => $value !== ''
        )));

        if ($niveaux !== []) {
            $placeholders = [];

            foreach ($niveaux as $index => $niveau) {
                $placeholder    = 'niveau_' . $index;
                $placeholders[] = ':' . $placeholder;
                $params[$placeholder] = $niveau;
            }

            $clauses[] = 'niveau IN (' . implode(', ', $placeholders) . ')';
        }

        // Filtre par statut : 1 = en cours, 0 = terminées.
        if (isset($criteria['en_cours']) && $criteria['en_cours'] !== null && $criteria['en_cours'] !== '') {
            $clauses[]          = 'en_cours = :en_cours';
            $params['en_cours'] = (int) $criteria['en_cours'];
        }

        // Filtre par catégorie(s) : la formation doit être rattachée à au moins
        // une des catégories demandées (le service élargit une catégorie racine
        // à ses sous-catégories). La sous-requête exploite l'index de la table
        // pivot et évite toute jointure qui dupliquerait les lignes.
        $categoryIds = $this->parseIds($criteria['categorie_ids'] ?? []);

        if ($categoryIds !== []) {
            $placeholders = [];

            foreach ($categoryIds as $index => $categoryId) {
                $placeholder          = 'categ_' . $index;
                $placeholders[]       = ':' . $placeholder;
                $params[$placeholder] = $categoryId;
            }

            $clauses[] = 'id IN (SELECT education_id FROM education_category WHERE category_id IN ('
                . implode(', ', $placeholders) . '))';
        }

        if ($clauses === []) {
            return ['', []];
        }

        return [' WHERE ' . implode(' AND ', $clauses), $params];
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
     * Construit la clause ORDER BY à partir d'une liste blanche.
     *
     * @param array<string, mixed> $criteria Critères de tri.
     *
     * @return string
     */
    private function buildOrder(array $criteria): string
    {
        $column = self::SORTABLE[(string) ($criteria['sort'] ?? 'date_debut')] ?? 'date_debut';
        $dir    = strtolower((string) ($criteria['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

        return sprintf(' ORDER BY %s %s, id DESC', $column, $dir);
    }

    /**
     * Transforme une ligne brute en entité Education.
     *
     * @param array<string, mixed> $row Ligne issue de la base.
     *
     * @return Education
     */
    private function hydrate(array $row): Education
    {
        $lines = preg_split('/\r\n|\r|\n/', (string) ($row['description'] ?? '')) ?: [];

        $row['description'] = array_values(array_filter(
            array_map('trim', $lines),
            static fn (string $line): bool => $line !== ''
        ));

        return Education::fromArray($row);
    }
}
