<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : CvRepository.php
 *  Rôle     : Dépôt du CV : accès en lecture/écriture au fichier data/cv.json.
 *  Couche   : Repositories
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Repositories;

/**
 * Dépôt assurant l'accès aux données brutes du CV.
 *
 * Le dépôt ne connaît QUE l'accès aux données : il ne transforme ni ne
 * formate le contenu, il le retourne tel quel.
 */
final class CvRepository extends AbstractJsonRepository
{
    /**
     * {@inheritDoc}
     */
    public function all(): array
    {
        return $this->readJson($this->path);
    }

    /**
     * {@inheritDoc}
     */
    public function save(array $data): bool
    {
        return $this->writeJson($this->path, $data);
    }

    /**
     * {@inheritDoc}
     *
     * Ici, « count » correspond au nombre d'expériences déclarées.
     */
    public function count(): int
    {
        $data = $this->all();

        return isset($data['experiences']) && is_array($data['experiences'])
            ? count($data['experiences'])
            : 0;
    }
}
