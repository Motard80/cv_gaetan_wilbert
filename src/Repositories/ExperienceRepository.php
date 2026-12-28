<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : ExperienceRepository.php
 *  Rôle     : Dépôt des expériences professionnelles (base de données).
 *  Couche   : Repositories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  La recherche couvre l'ensemble des champs textuels ; le tri s'appuie sur la
 *  date de début (ou sur un autre champ de la liste blanche). La cohérence
 *  « en cours » / date de fin est garantie au niveau du schéma par une
 *  contrainte CHECK et vérifiée en amont par le service.
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Experience;

/**
 * Accès aux données des expériences professionnelles.
 */
final class ExperienceRepository extends AbstractPdoRepository
{
    /**
     * Colonnes de tri autorisées (clé logique => expression SQL).
     *
     * @var array<string, string>
     */
    private const SORTABLE = [
        'date_debut' => 'date_debut',
        'date_fin'   => 'date_fin',
        'poste'      => 'poste',
        'entreprise' => 'entreprise',
        'position'   => 'position',
    ];

    /**
     * {@inheritDoc}
     */
    protected function table(): string
    {
        return 'experiences';
    }

    /**
     * {@inheritDoc}
     */
    public function find(int $id): ?Experience
    {
        $row = $this->row('SELECT * FROM experiences WHERE id = :id', ['id' => $id]);

        return $row === null ? null : Experience::fromArray($row);
    }

    /**
     * Retourne les expériences selon des critères de recherche/filtrage/tri.
     *
     * @param array{q?: string, en_cours?: int|null, sort?: string, dir?: string} $criteria Critères.
     *
     * @return array<int, Experience>
     */
    public function search(array $criteria = []): array
    {
        [$where, $params] = $this->buildFilters($criteria);
        $order            = $this->buildOrder($criteria);

        return $this->map($this->rows(
            'SELECT * FROM experiences' . $where . $order,
            $params
        ));
    }

    /**
     * Crée une expérience professionnelle.
     *
     * @param string      $poste        Intitulé du poste.
     * @param string      $entreprise   Employeur.
     * @param string      $localisation Lieu.
     * @param string      $description  Missions (texte multiligne).
     * @param string      $dateDebut    Date de début (AAAA-MM-JJ).
     * @param string|null $dateFin      Date de fin (null si en cours).
     * @param bool        $enCours      Expérience toujours active.
     * @param string      $icon         Icône d'affichage (emoji ou symbole court).
     *
     * @return int Identifiant créé.
     */
    public function create(
        string $poste,
        string $entreprise,
        string $localisation,
        string $description,
        string $dateDebut,
        ?string $dateFin,
        bool $enCours,
        string $icon = '',
    ): int {
        return $this->insertRow(
            'INSERT INTO experiences
                (poste, entreprise, localisation, description, date_debut, date_fin, en_cours, icon, position, created_at, updated_at)
             VALUES
                (:poste, :entreprise, :localisation, :description, :date_debut, :date_fin, :en_cours, :icon, :position, :created_at, :updated_at)',
            [
                'poste'        => $poste,
                'entreprise'   => $entreprise,
                'localisation' => $localisation,
                'description'  => $description,
                'date_debut'   => $dateDebut,
                'date_fin'     => $dateFin,
                'en_cours'     => $enCours ? 1 : 0,
                'icon'         => $icon,
                'position'     => 0,
                'created_at'   => $this->now(),
                'updated_at'   => $this->now(),
            ]
        );
    }

    /**
     * Met à jour une expérience professionnelle.
     *
     * @param int         $id           Identifiant.
     * @param string      $poste        Intitulé du poste.
     * @param string      $entreprise   Employeur.
     * @param string      $localisation Lieu.
     * @param string      $description  Missions.
     * @param string      $dateDebut    Date de début.
     * @param string|null $dateFin      Date de fin.
     * @param bool        $enCours      Expérience toujours active.
     * @param string      $icon         Icône d'affichage (emoji ou symbole court).
     *
     * @return bool Vrai si la ligne a été modifiée.
     */
    public function update(
        int $id,
        string $poste,
        string $entreprise,
        string $localisation,
        string $description,
        string $dateDebut,
        ?string $dateFin,
        bool $enCours,
        string $icon = '',
    ): bool {
        $statement = $this->execute(
            'UPDATE experiences
                SET poste = :poste, entreprise = :entreprise, localisation = :localisation,
                    description = :description, date_debut = :date_debut, date_fin = :date_fin,
                    en_cours = :en_cours, icon = :icon, updated_at = :updated_at
              WHERE id = :id',
            [
                'id'           => $id,
                'poste'        => $poste,
                'entreprise'   => $entreprise,
                'localisation' => $localisation,
                'description'  => $description,
                'date_debut'   => $dateDebut,
                'date_fin'     => $dateFin,
                'en_cours'     => $enCours ? 1 : 0,
                'icon'         => $icon,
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
        $conditions = [];
        $params     = [];

        $query = trim((string) ($criteria['q'] ?? ''));
        if ($query !== '') {
            // Un marqueur distinct par colonne : MySQL (requêtes préparées
            // natives) n'autorise pas la réutilisation d'un même marqueur.
            $like    = '%' . $query . '%';
            $columns = ['poste', 'entreprise', 'localisation', 'description'];
            $parts   = [];

            foreach ($columns as $index => $column) {
                $placeholder          = 'q_like_' . $index;
                $parts[]              = $column . ' LIKE :' . $placeholder;
                $params[$placeholder] = $like;
            }

            $conditions[] = '(' . implode(' OR ', $parts) . ')';
        }

        if (isset($criteria['en_cours']) && $criteria['en_cours'] !== null && $criteria['en_cours'] !== '') {
            $conditions[]       = 'en_cours = :en_cours';
            $params['en_cours'] = (int) $criteria['en_cours'];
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
        $column = self::SORTABLE[(string) ($criteria['sort'] ?? 'date_debut')] ?? 'date_debut';
        $dir    = strtolower((string) ($criteria['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

        return sprintf(' ORDER BY %s %s, id DESC', $column, $dir);
    }

    /**
     * Convertit des lignes brutes en entités Experience.
     *
     * @param array<int, array<string, mixed>> $rows Lignes issues de la base.
     *
     * @return array<int, Experience>
     */
    private function map(array $rows): array
    {
        return array_map(
            static fn (array $row): Experience => Experience::fromArray($row),
            $rows
        );
    }
}
