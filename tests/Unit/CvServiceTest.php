<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : CvServiceTest.php
 *  Rôle     : Tests unitaires du service du CV.
 *  Couche   : Tests / Unit
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le service lit l'intégralité du contenu (identité, compétences, expériences,
 *  loisirs, formations, projets, langues) dans la base de données. Ce test
 *  s'appuie sur la base de test MySQL « cvtest », y applique les migrations,
 *  insère un jeu de données minimal puis vérifie la lecture et la mise en forme.
 */

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Database\Connection;
use App\Database\Migrations\AddCategoryMetaAndFormationType;
use App\Database\Migrations\AddEducationEnCoursColumn;
use App\Database\Migrations\AddEducationExperienceIconColumn;
use App\Database\Migrations\AddEducationNiveauColumn;
use App\Database\Migrations\CreateContentSchema;
use App\Database\Migrations\CreateEducationSchema;
use App\Database\Migrations\CreateLanguageSchema;
use App\Database\Migrations\CreateProjectSchema;
use App\Database\Migrator;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Identity;
use App\Models\Skill;
use App\Repositories\CategoryRepository;
use App\Repositories\EducationRepository;
use App\Repositories\ExperienceRepository;
use App\Repositories\HobbyRepository;
use App\Repositories\IdentityRepository;
use App\Repositories\LanguageRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\SkillRepository;
use App\Services\CvService;
use App\Tests\TestCase;

/**
 * Vérifie la lecture et la mise en forme des données du CV.
 */
final class CvServiceTest extends TestCase
{
    /**
     * Connexion à la base de test MySQL.
     *
     * @var Connection
     */
    private Connection $connection;

    /**
     * Prépare une base de test MySQL vide puis applique les migrations.
     *
     * @return void
     */
    public function setUp(): void
    {
        $this->connection = new Connection('127.0.0.1', 3306, 'cvtest', 'root', '');
        $this->resetSchema();

        (new Migrator($this->connection, [
            new CreateContentSchema(),
            new CreateEducationSchema(),
            new CreateProjectSchema(),
            new CreateLanguageSchema(),
            new AddEducationNiveauColumn(),
            new AddEducationEnCoursColumn(),
            new AddCategoryMetaAndFormationType(),
            new AddEducationExperienceIconColumn(),
        ]))->migrate();

        // Catégories de compétences.
        $categories = new CategoryRepository($this->connection);
        $backEnd    = $categories->create('Back-end', 'competence', null, 0);
        $categories->create('Front-end', 'competence', null, 1);

        // Compétences rattachées au back-end.
        $skills = new SkillRepository($this->connection);
        $skills->create('PHP 8 (POO, MVC)', 5, null, $backEnd, null);
        $skills->create('MySQL', 4, null, $backEnd, null);

        // Expérience « en cours » (date de fin obligatoirement nulle).
        (new ExperienceRepository($this->connection))->create(
            'Développeur web',
            'Kelyalove',
            'Paris',
            "Conception de l’architecture MVC\nDéveloppement des modules",
            '2023-01-01',
            null,
            true
        );

        // Loisir.
        $loisirCategory = $categories->create('Sport', 'loisir', null, 0);
        (new HobbyRepository($this->connection))->create('VTT', 'Balades en forêt', $loisirCategory, null);

        // Formation éditable.
        (new EducationRepository($this->connection))->create(
            'BTS Développeur web',
            'Lycée Technique',
            'Paris',
            '2014',
            '2016',
            false,
            'rncp5',
            "Spécialité back-end\nProjet de fin d’études"
        );

        // Identité éditable.
        (new IdentityRepository($this->connection))->save(
            'Gaëtan Wilbert',
            'Développeur web',
            '1 rue des Tests, 75000 Paris',
            '06 14 59 37 45',
            'gaetan.wilbert@outlook.fr',
            'Résumé de présentation.'
        );

        // Projets et langues : désormais stockés en base de données.
        (new ProjectRepository($this->connection))->create(
            'Kelyalove',
            'Plateforme web',
            'PHP 8',
            '[À COMPLÉTER]'
        );

        (new LanguageRepository($this->connection))->create('Anglais', 'Courant');
    }

    /**
     * Ferme la connexion à la base de test.
     *
     * @return void
     */
    public function tearDown(): void
    {
        if (isset($this->connection)) {
            $this->connection->close();
        }
    }

    /**
     * Supprime toutes les tables de la base de test (propre à chaque cas).
     *
     * @return void
     */
    private function resetSchema(): void
    {
        $pdo = $this->connection->pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

        foreach ($this->connection->fetchAll('SHOW TABLES') as $row) {
            $pdo->exec(sprintf('DROP TABLE IF EXISTS `%s`', (string) array_values($row)[0]));
        }

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    /**
     * Construit le service branché sur la base de test MySQL.
     *
     * @return CvService
     */
    private function makeService(): CvService
    {
        return new CvService(
            new IdentityRepository($this->connection),
            new SkillRepository($this->connection),
            new ExperienceRepository($this->connection),
            new HobbyRepository($this->connection),
            new EducationRepository($this->connection),
            new ProjectRepository($this->connection),
            new LanguageRepository($this->connection),
        );
    }

    /**
     * L'identité doit être correctement typée et refléter la base de données.
     */
    public function testIdentite(): void
    {
        $identity = $this->makeService()->getIdentity();

        $this->assertInstanceOf(Identity::class, $identity);
        $this->assertSame('Gaëtan Wilbert', $identity->getNom());
        $this->assertSame('gaetan.wilbert@outlook.fr', $identity->getEmail());
        $this->assertSame('1 rue des Tests, 75000 Paris', $identity->getAdresse());
    }

    /**
     * Les compétences doivent être transformées en entités Skill et regroupées
     * par libellé de catégorie.
     */
    public function testCompetences(): void
    {
        $grouped = $this->makeService()->getSkillsByCategory();

        $this->assertCount(1, $grouped, 'Une seule catégorie est renseignée.');
        $this->assertTrue(isset($grouped['Back-end']), 'La catégorie « Back-end » est attendue.');
        $this->assertCount(2, $grouped['Back-end']);
        $this->assertInstanceOf(Skill::class, $grouped['Back-end'][0]);

        $noms = array_map(static fn (Skill $s): string => $s->getNom(), $grouped['Back-end']);
        $this->assertTrue(in_array('PHP 8 (POO, MVC)', $noms, true), 'La compétence PHP doit être présente.');
        $this->assertTrue(in_array('MySQL', $noms, true), 'La compétence MySQL doit être présente.');
    }

    /**
     * L'expérience « en cours » doit avoir une date de fin nulle et une période
     * se terminant par « Aujourd'hui ».
     */
    public function testExperienceEnCours(): void
    {
        $experiences = $this->makeService()->getExperiences();

        $this->assertCount(1, $experiences);
        $this->assertInstanceOf(Experience::class, $experiences[0]);
        $this->assertTrue($experiences[0]->isEnCours(), 'L’expérience doit être en cours.');
        $this->assertNull($experiences[0]->getDateFin());
        $this->assertCount(2, $experiences[0]->getMissions());
        $this->assertStringContains("Aujourd'hui", $experiences[0]->getPeriode());
    }

    /**
     * Les loisirs doivent être retournés sous forme d'entités typées.
     */
    public function testLoisirs(): void
    {
        $hobbies = $this->makeService()->getHobbies();

        $this->assertCount(1, $hobbies);
        $this->assertSame('VTT', $hobbies[0]->getNom());
        $this->assertSame('Sport', $hobbies[0]->getCategorieNom());
    }

    /**
     * Les formations proviennent désormais de la base et exposent leur diplôme,
     * leur période et leurs détails.
     */
    public function testFormations(): void
    {
        $education = $this->makeService()->getEducation();

        $this->assertCount(1, $education);
        $this->assertInstanceOf(Education::class, $education[0]);
        $this->assertSame('BTS Développeur web', $education[0]->getDiplome());
        $this->assertSame('Lycée Technique', $education[0]->getEtablissement());
        $this->assertSame('2014', $education[0]->getDateDebut());
        $this->assertSame('rncp5', $education[0]->getNiveau());
        $this->assertStringContains('Niveau 5', $education[0]->getNiveauLibelle());
        $this->assertCount(2, $education[0]->getDescription());
    }

    /**
     * La sérialisation complète expose la structure attendue.
     */
    public function testSerialisation(): void
    {
        $array = $this->makeService()->toArray();

        $this->assertTrue(isset($array['identity']), 'La clé « identity » est attendue.');
        $this->assertSame('Gaëtan Wilbert', $array['identity']['nom']);
        $this->assertCount(1, $array['projects']);
        $this->assertSame('Kelyalove', $array['projects'][0]['nom']);
        $this->assertCount(1, $array['languages']);
        $this->assertSame('Anglais', $array['languages'][0]['nom']);
        $this->assertCount(1, $array['education']);
        $this->assertSame('BTS Développeur web', $array['education'][0]['diplome']);
        $this->assertCount(1, $array['hobbies']);
    }
}
