<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : CvService.php
 *  Rôle     : Logique métier du CV (lecture et mise en forme des données).
 *  Couche   : Services
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  L'intégralité du contenu (identité, compétences, expériences, loisirs,
 *  formations, projets, langues) est lue depuis la base de données : chaque
 *  modification effectuée dans l'interface d'administration est donc
 *  immédiatement répercutée sur le site public. Aucune donnée n'est plus lue
 *  dans un fichier statique au format JSON.
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\Education;
use App\Models\Experience;
use App\Models\Hobby;
use App\Models\Identity;
use App\Models\Language;
use App\Models\Project;
use App\Models\Skill;
use App\Repositories\EducationRepository;
use App\Repositories\ExperienceRepository;
use App\Repositories\HobbyRepository;
use App\Repositories\IdentityRepository;
use App\Repositories\LanguageRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\SkillRepository;

/**
 * Fournit les données du CV sous forme d'entités typées.
 */
final class CvService
{
    /**
     * @param IdentityRepository   $identity    Dépôt de la ligne d'identité.
     * @param SkillRepository      $skills      Dépôt des compétences.
     * @param ExperienceRepository $experiences Dépôt des expériences.
     * @param HobbyRepository      $hobbies     Dépôt des loisirs.
     * @param EducationRepository  $education   Dépôt des formations.
     * @param ProjectRepository    $projects    Dépôt des projets.
     * @param LanguageRepository   $languages   Dépôt des langues.
     */
    public function __construct(
        private readonly IdentityRepository $identity,
        private readonly SkillRepository $skills,
        private readonly ExperienceRepository $experiences,
        private readonly HobbyRepository $hobbies,
        private readonly EducationRepository $education,
        private readonly ProjectRepository $projects,
        private readonly LanguageRepository $languages,
    ) {
    }

    /**
     * Retourne les informations d'identité affichées en tête du site.
     *
     * @return Identity
     */
    public function getIdentity(): Identity
    {
        return $this->identity->get();
    }

    /**
     * Retourne l'ensemble des compétences (triées par catégorie puis nom).
     *
     * @return array<int, Skill>
     */
    public function getSkills(): array
    {
        return $this->skills->search(['sort' => 'categorie']);
    }

    /**
     * Retourne les compétences regroupées par libellé de catégorie, l'ordre des
     * catégories suivant celui du tri de la liste source.
     *
     * @return array<string, array<int, Skill>>
     */
    public function getSkillsByCategory(): array
    {
        return self::groupByCategory($this->getSkills());
    }

    /**
     * Retourne les expériences professionnelles, de la plus récente à la plus
     * ancienne (tri sur la date de début).
     *
     * @return array<int, Experience>
     */
    public function getExperiences(): array
    {
        return $this->experiences->search(['sort' => 'date_debut', 'dir' => 'desc']);
    }

    /**
     * Retourne les loisirs (classés par catégorie puis nom).
     *
     * @return array<int, Hobby>
     */
    public function getHobbies(): array
    {
        return $this->hobbies->search(['sort' => 'categorie']);
    }

    /**
     * Retourne les formations, de la plus récente à la plus ancienne (tri sur
     * la date de début).
     *
     * @return array<int, Education>
     */
    public function getEducation(): array
    {
        return $this->education->search(['sort' => 'date_debut', 'dir' => 'desc']);
    }

    /**
     * Retourne les projets (classés par position).
     *
     * @return array<int, Project>
     */
    public function getProjects(): array
    {
        return $this->projects->search(['sort' => 'position']);
    }

    /**
     * Retourne les langues (classées par position).
     *
     * @return array<int, Language>
     */
    public function getLanguages(): array
    {
        return $this->languages->search(['sort' => 'position']);
    }

    /**
     * Retourne l'intégralité du CV sous forme d'entités.
     *
     * @return array<string, mixed>
     */
    public function getAll(): array
    {
        $skills = $this->getSkills();

        return [
            'identity'         => $this->getIdentity(),
            'skills'           => $skills,
            'skillsByCategory' => self::groupByCategory($skills),
            'experiences'      => $this->getExperiences(),
            'hobbies'          => $this->getHobbies(),
            'education'        => $this->getEducation(),
            'projects'         => $this->getProjects(),
            'languages'        => $this->getLanguages(),
        ];
    }

    /**
     * Retourne l'intégralité du CV sous forme de tableaux simples
     * (prêt pour la sérialisation JSON).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'identity'    => $this->getIdentity()->toArray(),
            'skills'      => array_map(static fn (Skill $s): array => $s->toArray(), $this->getSkills()),
            'experiences' => array_map(static fn (Experience $e): array => $e->toArray(), $this->getExperiences()),
            'hobbies'     => array_map(static fn (Hobby $h): array => $h->toArray(), $this->getHobbies()),
            'education'   => array_map(static fn (Education $e): array => $e->toArray(), $this->getEducation()),
            'projects'    => array_map(static fn (Project $p): array => $p->toArray(), $this->getProjects()),
            'languages'   => array_map(static fn (Language $l): array => $l->toArray(), $this->getLanguages()),
        ];
    }

    /**
     * Regroupe une liste de compétences par libellé de catégorie.
     *
     * @param array<int, Skill> $skills Compétences triées.
     *
     * @return array<string, array<int, Skill>>
     */
    private static function groupByCategory(array $skills): array
    {
        $grouped = [];

        foreach ($skills as $skill) {
            $grouped[$skill->getCategorieNom()][] = $skill;
        }

        return $grouped;
    }
}
