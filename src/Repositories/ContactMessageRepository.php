<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : ContactMessageRepository.php
 *  Rôle     : Dépôt des messages de contact (base de données).
 *  Couche   : Repositories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Les messages étaient auparavant écrits dans des fichiers JSON
 *  (data/messages/*.json) ; ils sont désormais persistés dans la table
 *  contact_messages. Aucun envoi d'e-mail n'est réalisé : aucun serveur SMTP
 *  n'est configuré.
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\RepositoryInterface;
use App\Database\Connection;

/**
 * Dépôt persistant les messages du formulaire de contact.
 */
final class ContactMessageRepository implements RepositoryInterface
{
    /**
     * @param Connection $connection Connexion à la base de données.
     */
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * @return array<int, array<string, mixed>> Messages, du plus récent au plus ancien.
     */
    public function all(): array
    {
        return $this->connection->fetchAll(
            'SELECT id, nom, email, sujet, message, date_envoi, ip FROM contact_messages
              ORDER BY created_at DESC, id DESC'
        );
    }

    /**
     * {@inheritDoc}
     *
     * Enregistre un nouveau message ; « date_envoi » provient de l'entité.
     */
    public function save(array $data): bool
    {
        return $this->connection->insert(
            'INSERT INTO contact_messages (nom, email, sujet, message, date_envoi, ip)
             VALUES (:nom, :email, :sujet, :message, :date_envoi, :ip)',
            [
                'nom'        => (string) ($data['nom'] ?? ''),
                'email'      => (string) ($data['email'] ?? ''),
                'sujet'      => (string) ($data['sujet'] ?? ''),
                'message'    => (string) ($data['message'] ?? ''),
                'date_envoi' => (string) ($data['date_envoi'] ?? ''),
                'ip'         => (string) ($data['ip'] ?? ''),
            ]
        ) > 0;
    }

    /**
     * {@inheritDoc}
     */
    public function count(): int
    {
        $row = $this->connection->fetchOne('SELECT COUNT(*) AS total FROM contact_messages');

        return (int) ($row['total'] ?? 0);
    }
}
