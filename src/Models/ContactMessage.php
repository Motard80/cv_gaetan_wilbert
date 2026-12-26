<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : ContactMessage.php
 *  Rôle     : Entité « Message de contact ».
 *  Couche   : Models
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

/**
 * Représente un message envoyé via le formulaire de contact.
 */
final class ContactMessage extends AbstractModel
{
    /**
     * @param string   $nom       Nom de l'expéditeur.
     * @param string   $email     Adresse e-mail de l'expéditeur.
     * @param string   $sujet     Sujet du message.
     * @param string   $message   Corps du message.
     * @param string   $dateEnvoi Date d'envoi au format ISO 8601.
     * @param string   $ip        Adresse IP de l'expéditeur.
     * @param int|null $id        Identifiant technique.
     */
    public function __construct(
        private readonly string $nom,
        private readonly string $email,
        private readonly string $sujet,
        private readonly string $message,
        private readonly string $dateEnvoi,
        private readonly string $ip = '',
        ?int $id = null,
    ) {
        parent::__construct($id);
    }

    /**
     * Construit un message à partir d'un tableau associatif.
     *
     * @param array<string, mixed> $data Données sources.
     *
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['nom'] ?? ''),
            (string) ($data['email'] ?? ''),
            (string) ($data['sujet'] ?? ''),
            (string) ($data['message'] ?? ''),
            (string) ($data['date_envoi'] ?? ''),
            (string) ($data['ip'] ?? ''),
            isset($data['id']) ? (int) $data['id'] : null,
        );
    }

    /**
     * Retourne le nom de l'expéditeur.
     *
     * @return string
     */
    public function getNom(): string
    {
        return $this->nom;
    }

    /**
     * Retourne l'adresse e-mail de l'expéditeur.
     *
     * @return string
     */
    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * Retourne le sujet du message.
     *
     * @return string
     */
    public function getSujet(): string
    {
        return $this->sujet;
    }

    /**
     * Retourne le corps du message.
     *
     * @return string
     */
    public function getMessage(): string
    {
        return $this->message;
    }

    /**
     * Retourne la date d'envoi.
     *
     * @return string
     */
    public function getDateEnvoi(): string
    {
        return $this->dateEnvoi;
    }

    /**
     * Retourne l'adresse IP de l'expéditeur.
     *
     * @return string
     */
    public function getIp(): string
    {
        return $this->ip;
    }

    /**
     * {@inheritDoc}
     */
    public function toArray(): array
    {
        return [
            'id'         => $this->getId(),
            'nom'        => $this->nom,
            'email'      => $this->email,
            'sujet'      => $this->sujet,
            'message'    => $this->message,
            'date_envoi' => $this->dateEnvoi,
            'ip'         => $this->ip,
        ];
    }
}
