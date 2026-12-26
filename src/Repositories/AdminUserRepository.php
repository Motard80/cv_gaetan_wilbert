<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AdminUserRepository.php
 *  Rôle     : Dépôt des comptes administrateurs (base de données).
 *  Couche   : Repositories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le dépôt ne manipule jamais de mot de passe en clair : seules les empreintes
 *  produites par password_hash() transitent et sont stockées.
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Models\AdminUser;

/**
 * Accès aux données des comptes d'administration.
 */
final class AdminUserRepository extends AbstractPdoRepository
{
    /**
     * {@inheritDoc}
     */
    protected function table(): string
    {
        return 'admin_users';
    }

    /**
     * {@inheritDoc}
     */
    public function find(int $id): ?AdminUser
    {
        $row = $this->row('SELECT * FROM admin_users WHERE id = :id', ['id' => $id]);

        return $row === null ? null : AdminUser::fromArray($row);
    }

    /**
     * Recherche un compte par son adresse e-mail.
     *
     * @param string $email Adresse e-mail de connexion.
     *
     * @return AdminUser|null
     */
    public function findByEmail(string $email): ?AdminUser
    {
        $row = $this->row(
            'SELECT * FROM admin_users WHERE email = :email',
            ['email' => $email]
        );

        return $row === null ? null : AdminUser::fromArray($row);
    }

    /**
     * Crée un compte administrateur.
     *
     * @param string $email        Adresse e-mail.
     * @param string $passwordHash Empreinte du mot de passe.
     * @param bool   $mustChange   Changement de mot de passe imposé.
     *
     * @return int Identifiant créé.
     */
    public function create(string $email, string $passwordHash, bool $mustChange = true): int
    {
        return $this->insertRow(
            'INSERT INTO admin_users (email, password_hash, must_change_password, created_at)
             VALUES (:email, :password_hash, :must_change_password, :created_at)',
            [
                'email'                => $email,
                'password_hash'        => $passwordHash,
                'must_change_password' => $mustChange ? 1 : 0,
                'created_at'           => $this->now(),
            ]
        );
    }

    /**
     * Met à jour le mot de passe d'un compte.
     *
     * @param int    $id           Identifiant du compte.
     * @param string $passwordHash Nouvelle empreinte.
     * @param bool   $mustChange   Changement imposé à la prochaine connexion.
     *
     * @return bool Vrai si la ligne a été modifiée.
     */
    public function updatePassword(int $id, string $passwordHash, bool $mustChange): bool
    {
        $statement = $this->execute(
            'UPDATE admin_users
                SET password_hash = :password_hash, must_change_password = :must_change_password
              WHERE id = :id',
            [
                'id'                   => $id,
                'password_hash'        => $passwordHash,
                'must_change_password' => $mustChange ? 1 : 0,
            ]
        );

        return $statement->rowCount() > 0;
    }

    /**
     * Enregistre l'horodatage de la dernière connexion.
     *
     * @param int $id Identifiant du compte.
     *
     * @return void
     */
    public function touchLastLogin(int $id): void
    {
        $this->execute(
            'UPDATE admin_users SET last_login_at = :last_login_at WHERE id = :id',
            ['id' => $id, 'last_login_at' => $this->now()]
        );
    }
}
