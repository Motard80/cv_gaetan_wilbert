<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : DashboardService.php
 *  Rôle     : Agrégation des compteurs affichés sur le tableau de bord.
 *  Couche   : Services
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le service ne fait qu'agréger des comptages issus des dépôts : il fournit au
 *  tableau de bord un résumé des éléments de contenu existants.
 */

declare(strict_types=1);

namespace App\Services;

use App\Repositories\CategoryRepository;
use App\Repositories\EducationRepository;
use App\Repositories\ExperienceRepository;
use App\Repositories\HobbyRepository;
use App\Repositories\LanguageRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\SkillRepository;

/**
 * Fournit les statistiques du tableau de bord d'administration.
 */
final class DashboardService
{
    /**
     * @param SkillRepository      $skills      Dépôt des compétences.
     * @param ExperienceRepository $experiences Dépôt des expériences.
     * @param HobbyRepository      $hobbies     Dépôt des loisirs.
     * @param CategoryRepository   $categories  Dépôt des catégories.
     * @param EducationRepository  $education   Dépôt des formations.
     * @param ProjectRepository    $projects    Dépôt des projets.
     * @param LanguageRepository   $languages   Dépôt des langues.
     */
    public function __construct(
        private readonly SkillRepository $skills,
        private readonly ExperienceRepository $experiences,
        private readonly HobbyRepository $hobbies,
        private readonly CategoryRepository $categories,
        private readonly EducationRepository $education,
        private readonly ProjectRepository $projects,
        private readonly LanguageRepository $languages,
    ) {
    }

    /**
     * Retourne le résumé des contenus existants.
     *
     * @return array{skills: int, experiences: int, hobbies: int, categories: int,
     *               education: int, projects: int, languages: int,
     *               rootCompetences: int, rootHobbies: int, subCategories: int}
     */
    public function summary(): array
    {
        $categories      = $this->categories->all();
        $rootCompetences = 0;
        $rootHobbies     = 0;
        $subCategories   = 0;

        foreach ($categories as $category) {
            if ($category->isRoot()) {
                if ($category->getType() === 'competence') {
                    $rootCompetences++;
                } elseif ($category->getType() === 'loisir') {
                    $rootHobbies++;
                }
            } else {
                $subCategories++;
            }
        }

        return [
            'skills'          => $this->skills->count(),
            'experiences'     => $this->experiences->count(),
            'hobbies'         => $this->hobbies->count(),
            'categories'      => count($categories),
            'education'       => $this->education->count(),
            'projects'        => $this->projects->count(),
            'languages'       => $this->languages->count(),
            'rootCompetences' => $rootCompetences,
            'rootHobbies'     => $rootHobbies,
            'subCategories'   => $subCategories,
        ];
    }
}
