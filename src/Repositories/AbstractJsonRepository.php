<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AbstractJsonRepository.php
 *  Rôle     : Base abstraite des dépôts s'appuyant sur des fichiers JSON.
 *  Couche   : Repositories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Ce dépôt factorise tout ce qui est commun aux dépôts JSON : lecture,
 *  écriture et encodage/décodage. Aucune logique métier n'y figure.
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\RepositoryInterface;

/**
 * Implémentation de base d'un dépôt persistant en JSON.
 *
 * Le chemin fourni peut désigner un fichier (lecture/écriture directe) ou un
 * dossier (un fichier par enregistrement) : les dépôts concrets en décident.
 */
abstract class AbstractJsonRepository implements RepositoryInterface
{
    /**
     * Chemin (fichier ou dossier) géré par le dépôt.
     *
     * @var string
     */
    protected readonly string $path;

    /**
     * @param string $path Chemin absolu du fichier ou du dossier de données.
     */
    public function __construct(string $path)
    {
        $this->path = rtrim($path, '/\\');
    }

    /**
     * Lit un fichier JSON et retourne son contenu décodé.
     *
     * @param string $file Chemin du fichier à lire.
     *
     * @return array<string, mixed> Tableau décodé (vide si fichier absent/invalide).
     */
    protected function readJson(string $file): array
    {
        if (!is_file($file)) {
            return [];
        }

        $raw = file_get_contents($file);

        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        return is_array($data) ? $data : [];
    }

    /**
     * Encode un tableau et l'écrit dans un fichier JSON.
     *
     * @param string               $file Données destination.
     * @param array<string, mixed> $data Données à écrire.
     *
     * @return bool Vrai si l'écriture a réussi.
     */
    protected function writeJson(string $file, array $data): bool
    {
        $this->ensureDirectory(dirname($file));

        $json = json_encode(
            $data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        if ($json === false) {
            return false;
        }

        return file_put_contents($file, $json) !== false;
    }

    /**
     * Crée un dossier (et ses parents) s'il n'existe pas.
     *
     * @param string $directory Chemin du dossier.
     *
     * @return void
     *
     * @throws \RuntimeException Si le dossier ne peut pas être créé.
     */
    protected function ensureDirectory(string $directory): void
    {
        if (is_dir($directory)) {
            return;
        }

        if (!mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException(sprintf('Impossible de créer le dossier : %s', $directory));
        }
    }
}
