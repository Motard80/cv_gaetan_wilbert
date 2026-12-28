<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : SkillService.php
 *  Rôle     : Logique métier des compétences.
 *  Couche   : Services
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le service valide les saisies, garantit la cohérence du classement (la
 *  sous-catégorie doit appartenir à la catégorie choisie) puis délègue la
 *  persistance au dépôt. Aucune requête SQL n'est écrite ici.
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\Skill;
use App\Repositories\CategoryRepository;
use App\Repositories\SkillRepository;
use App\Utils\Sanitizer;

/**
 * Orchestre la gestion des compétences.
 */
final class SkillService
{
    /**
     * @param SkillRepository    $skills     Dépôt des compétences.
     * @param CategoryRepository $categories Dépôt des catégories.
     */
    public function __construct(
        private readonly SkillRepository $skills,
        private readonly CategoryRepository $categories,
    ) {
    }

    /**
     * Retourne les compétences selon des critères de recherche/filtrage/tri.
     *
     * @param array<string, mixed> $criteria Critères.
     *
     * @return array<int, Skill>
     */
    public function list(array $criteria = []): array
    {
        return $this->skills->search($criteria);
    }

    /**
     * Retourne une compétence par son identifiant.
     *
     * @param int $id Identifiant.
     *
     * @return Skill|null
     */
    public function find(int $id): ?Skill
    {
        return $this->skills->find($id);
    }

    /**
     * Crée ou met à jour une compétence.
     *
     * @param int|null             $id   Identifiant (null pour une création).
     * @param array<string, mixed> $data Données brutes du formulaire.
     *
     * @return array{success: bool, errors: array<string, string>}
     */
    public function save(?int $id, array $data): array
    {
        $nom             = Sanitizer::text((string) ($data['nom'] ?? ''));
        $niveau          = trim((string) ($data['niveau'] ?? ''));
        $info            = Sanitizer::text((string) ($data['info'] ?? ''));
        $categorieId     = (int) ($data['categorie_id'] ?? 0);
        $sousCategorieId = $this->parseOptionalId((string) ($data['sous_categorie_id'] ?? ''));

        $errors = [];

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $errors['nom'] = 'Le nom doit comporter entre 2 et 100 caractères.';
        }

        if (preg_match('/^[1-5]$/', $niveau) !== 1) {
            $errors['niveau'] = 'Le niveau de maîtrise doit être compris entre 1 et 5.';
        }

        if (mb_strlen($info) > 500) {
            $errors['info'] = 'Les informations complémentaires ne peuvent dépasser 500 caractères.';
        }

        // La catégorie doit exister, être une racine et relever du module « compétence ».
        $categorie = $categorieId > 0 ? $this->categories->find($categorieId) : null;

        if ($categorie === null) {
            $errors['categorie_id'] = 'Merci de sélectionner une catégorie valide.';
        } elseif (!$categorie->isRoot() || $categorie->getType() !== 'competence') {
            $errors['categorie_id'] = 'La catégorie sélectionnée n’est pas une catégorie de compétences valide.';
        }

        // La sous-catégorie, si renseignée, doit être enfant de la catégorie choisie.
        if ($sousCategorieId !== null) {
            $sousCategorie = $this->categories->find($sousCategorieId);

            if ($sousCategorie === null) {
                $errors['sous_categorie_id'] = 'La sous-catégorie sélectionnée est introuvable.';
            } elseif ($sousCategorie->getParentId() !== $categorieId) {
                $errors['sous_categorie_id'] = 'La sous-catégorie ne dépend pas de la catégorie choisie.';
            }
        }

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        $niveauInt = (int) $niveau;
        $infoValue = $info === '' ? null : $info;

        if ($id === null) {
            $this->skills->create($nom, $niveauInt, $infoValue, $categorieId, $sousCategorieId);
        } else {
            $this->skills->update($id, $nom, $niveauInt, $infoValue, $categorieId, $sousCategorieId);
        }

        return ['success' => true, 'errors' => []];
    }

    /**
     * Supprime une compétence.
     *
     * @param int $id Identifiant.
     *
     * @return bool Vrai si la suppression a réussi.
     */
    public function delete(int $id): bool
    {
        return $this->skills->delete($id);
    }

    /**
     * Remonte une compétence d'un rang dans l'ordre d'affichage.
     *
     * @param int $id Identifiant.
     *
     * @return bool Vrai si le déplacement a eu lieu (faux si déjà en tête).
     */
    public function moveUp(int $id): bool
    {
        return $this->skills->moveUp($id);
    }

    /**
     * Descend une compétence d'un rang dans l'ordre d'affichage.
     *
     * @param int $id Identifiant.
     *
     * @return bool Vrai si le déplacement a eu lieu (faux si déjà en fin).
     */
    public function moveDown(int $id): bool
    {
        return $this->skills->moveDown($id);
    }

    /**
     * Compte le nombre de compétences.
     *
     * @return int
     */
    public function count(): int
    {
        return $this->skills->count();
    }

    /**
     * Convertit une valeur de formulaire en identifiant optionnel.
     *
     * @param string $value Valeur brute.
     *
     * @return int|null
     */
    private function parseOptionalId(string $value): ?int
    {
        $value = trim($value);

        return ($value === '' || $value === '0' || !is_numeric($value)) ? null : (int) $value;
    }
}
