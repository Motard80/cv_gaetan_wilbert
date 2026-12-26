<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : IdentityRepository.php
 *  Rôle     : Dépôt des informations d'identité (base de données).
 *  Couche   : Repositories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  La table « identity » ne contient qu'une seule ligne (id = 1), créée par la
 *  migration initiale. L'édition s'effectue donc toujours par UPDATE.
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Identity;

/**
 * Accès aux données de la ligne unique d'identité.
 */
final class IdentityRepository extends AbstractPdoRepository
{
    /**
     * Identifiant de la ligne unique.
     *
     * @var int
     */
    private const SINGLETON_ID = 1;

    /**
     * {@inheritDoc}
     */
    protected function table(): string
    {
        return 'identity';
    }

    /**
     * {@inheritDoc}
     *
     * @param int $id Identifiant (toujours 1).
     */
    public function find(int $id): ?Identity
    {
        $row = $this->row('SELECT * FROM identity WHERE id = :id', ['id' => self::SINGLETON_ID]);

        return $row === null ? null : Identity::fromArray($row);
    }

    /**
     * Retourne l'identité courante (ligne unique).
     *
     * @return Identity
     */
    public function get(): Identity
    {
        return $this->find(self::SINGLETON_ID)
            ?? new Identity('', '', '', '', '', '');
    }

    /**
     * Enregistre les informations d'identité.
     *
     * @param string $nom       Nom complet.
     * @param string $titre     Intitulé de poste.
     * @param string $adresse   Adresse postale.
     * @param string $telephone Numéro de téléphone.
     * @param string $email     Adresse e-mail.
     * @param string $resume    Résumé / accroche.
     *
     * @return bool Vrai si l'enregistrement a réussi.
     */
    public function save(string $nom, string $titre, string $adresse, string $telephone, string $email, string $resume): bool
    {
        $statement = $this->execute(
            'UPDATE identity
                SET nom = :nom, titre = :titre, adresse = :adresse,
                    telephone = :telephone, email = :email, resume = :resume,
                    updated_at = :updated_at
              WHERE id = :id',
            [
                'id'         => self::SINGLETON_ID,
                'nom'        => $nom,
                'titre'      => $titre,
                'adresse'    => $adresse,
                'telephone'  => $telephone,
                'email'      => $email,
                'resume'     => $resume,
                'updated_at' => $this->now(),
            ]
        );

        return $statement->rowCount() >= 0;
    }
}
