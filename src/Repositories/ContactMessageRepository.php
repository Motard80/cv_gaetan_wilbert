<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : ContactMessageRepository.php
 *  Rôle     : Dépôt des messages de contact (un fichier JSON par message).
 *  Couche   : Repositories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Les messages sont écrits dans data/messages/<horodatage>.json. Aucun envoi
 *  d'e-mail n'est réalisé : aucun serveur SMTP n'est configuré.
 */

declare(strict_types=1);

namespace App\Repositories;

/**
 * Dépôt persistant les messages du formulaire de contact.
 */
final class ContactMessageRepository extends AbstractJsonRepository
{
    /**
     * {@inheritDoc}
     *
     * Chaque fichier du dossier correspond à un message.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $messages = [];

        foreach ($this->files() as $file) {
            $messages[] = $this->readJson($file);
        }

        return $messages;
    }

    /**
     * {@inheritDoc}
     *
     * Écrit un nouveau message dans un fichier horodaté unique.
     */
    public function save(array $data): bool
    {
        $this->ensureDirectory($this->path);
        $file = $this->path . DIRECTORY_SEPARATOR . $this->buildFileName();

        return $this->writeJson($file, $data);
    }

    /**
     * {@inheritDoc}
     */
    public function count(): int
    {
        return count($this->files());
    }

    /**
     * Liste les fichiers de messages présents dans le dossier.
     *
     * @return array<int, string> Chemins absolus triés par nom croissant.
     */
    private function files(): array
    {
        if (!is_dir($this->path)) {
            return [];
        }

        $files = glob($this->path . DIRECTORY_SEPARATOR . '*.json');

        if ($files === false) {
            return [];
        }

        sort($files);

        return $files;
    }

    /**
     * Construit un nom de fichier horodaté et unique.
     *
     * Le suffixe aléatoire évite toute collision si deux messages sont envoyés
     * dans la même seconde.
     *
     * @return string
     */
    private function buildFileName(): string
    {
        return date('Y-m-d_H-i-s') . '-' . bin2hex(random_bytes(4)) . '.json';
    }
}
