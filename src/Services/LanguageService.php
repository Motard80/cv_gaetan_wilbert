<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : LanguageService.php
 *  Rôle     : Logique métier des langues.
 *  Couche   : Services
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Une langue est décrite par son nom et son niveau de maîtrise. Le service
 *  valide les champs puis délègue la persistance au dépôt.
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\Language;
use App\Repositories\LanguageRepository;
use App\Utils\Sanitizer;

/**
 * Orchestre la gestion des langues.
 */
final class LanguageService
{
    /**
     * @param LanguageRepository $languages Dépôt des langues.
     */
    public function __construct(
        private readonly LanguageRepository $languages,
    ) {
    }

    /**
     * Retourne les langues selon des critères de recherche/tri.
     *
     * @param array<string, mixed> $criteria Critères.
     *
     * @return array<int, Language>
     */
    public function list(array $criteria = []): array
    {
        return $this->languages->search($criteria);
    }

    /**
     * Retourne une langue par son identifiant.
     *
     * @param int $id Identifiant.
     *
     * @return Language|null
     */
    public function find(int $id): ?Language
    {
        return $this->languages->find($id);
    }

    /**
     * Crée ou met à jour une langue.
     *
     * @param int|null             $id   Identifiant (null pour une création).
     * @param array<string, mixed> $data Données brutes du formulaire.
     *
     * @return array{success: bool, errors: array<string, string>}
     */
    public function save(?int $id, array $data): array
    {
        $nom    = Sanitizer::text((string) ($data['nom'] ?? ''));
        $niveau = Sanitizer::text((string) ($data['niveau'] ?? ''));

        $errors = [];

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $errors['nom'] = 'Le nom de la langue doit comporter entre 2 et 100 caractères.';
        }

        if (mb_strlen($niveau) < 2 || mb_strlen($niveau) > 100) {
            $errors['niveau'] = 'Le niveau doit comporter entre 2 et 100 caractères.';
        }

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        if ($id === null) {
            $this->languages->create($nom, $niveau);
        } else {
            $this->languages->update($id, $nom, $niveau);
        }

        return ['success' => true, 'errors' => []];
    }

    /**
     * Supprime une langue.
     *
     * @param int $id Identifiant.
     *
     * @return bool Vrai si la suppression a réussi.
     */
    public function delete(int $id): bool
    {
        return $this->languages->delete($id);
    }

    /**
     * Compte le nombre de langues.
     *
     * @return int
     */
    public function count(): int
    {
        return $this->languages->count();
    }
}
