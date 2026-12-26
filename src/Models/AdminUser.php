<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AdminUser.php
 *  Rôle     : Entité « Administrateur ».
 *  Couche   : Models
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

/**
 * Représente un compte d'administration.
 *
 * Le mot de passe n'est jamais conservé en clair : seule son empreinte
 * (produite par password_hash) est portée par l'entité.
 */
final class AdminUser extends AbstractModel
{
    /**
     * @param string      $email              Adresse e-mail de connexion.
     * @param string      $passwordHash       Empreinte du mot de passe.
     * @param bool        $mustChangePassword Changement de mot de passe imposé.
     * @param string|null $lastLoginAt        Horodatage de la dernière connexion.
     * @param int|null    $id                 Identifiant technique.
     */
    public function __construct(
        private readonly string $email,
        private readonly string $passwordHash,
        private readonly bool $mustChangePassword = true,
        private readonly ?string $lastLoginAt = null,
        ?int $id = null,
    ) {
        parent::__construct($id);
    }

    /**
     * Construit un administrateur à partir d'un tableau associatif.
     *
     * @param array<string, mixed> $data Données sources.
     *
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['email'] ?? ''),
            (string) ($data['password_hash'] ?? ''),
            (bool) ($data['must_change_password'] ?? false),
            isset($data['last_login_at']) ? (string) $data['last_login_at'] : null,
            isset($data['id']) ? (int) $data['id'] : null,
        );
    }

    /**
     * Retourne l'adresse e-mail de connexion.
     *
     * @return string
     */
    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * Retourne l'empreinte du mot de passe.
     *
     * @return string
     */
    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    /**
     * Indique si un changement de mot de passe est imposé.
     *
     * @return bool
     */
    public function mustChangePassword(): bool
    {
        return $this->mustChangePassword;
    }

    /**
     * Retourne l'horodatage de la dernière connexion.
     *
     * @return string|null
     */
    public function getLastLoginAt(): ?string
    {
        return $this->lastLoginAt;
    }

    /**
     * {@inheritDoc}
     */
    public function toArray(): array
    {
        return [
            'id'                   => $this->getId(),
            'email'                => $this->email,
            'password_hash'        => $this->passwordHash,
            'must_change_password' => $this->mustChangePassword,
            'last_login_at'        => $this->lastLoginAt,
        ];
    }
}
