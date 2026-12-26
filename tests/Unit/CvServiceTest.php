<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : CvServiceTest.php
 *  Rôle     : Tests unitaires du service du CV.
 *  Couche   : Tests / Unit
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le service agrège deux sources : la base de données (identité, compétences,
 *  expériences, loisirs) et le dépôt statique JSON (formations, projets,
 *  langues). Ce test construit une base SQLite temporaire, y insère un jeu de
 *  données minimal puis vérifie la lecture et la mise en forme.
 */

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Database\Connection;
use App\Database\Migrations\CreateContentSchema;
use App\Database\Migrator;
use App\Models\Experience;
use App\Models\Identity;
use App\Models\Skill;
use App\Repositories\CategoryRepository;
use App\Repositories\CvRepository;
use App\Repositories\ExperienceRepository;
use App\Repositories\HobbyRepository;
use App\Repositories\IdentityRepository;
use App\Repositories\SkillRepository;
use App\Services\CvService;
use App\Tests\TestCase;

/**
 * Vérifie la lecture et la mise en forme des données du CV.
 */
final class CvServiceTest extends TestCase
{
    /**
     * Chemin de la base SQLite temporaire.
     *
     * @var string
     */
    private string $databasePath = '';

    /**
     * Chemin du fichier de données statiques temporaire.
     *
     * @var string
     */
    private string $fixturePath = '';

    /**
     * Connexion à la base de test.
     *
     * @var Connection
     */
    private Connection $connection;

    /**
     * Crée une base de contenu temporaire et le fichier statique associé.
     *
     * @return void
     */
    public function setUp(): void
    {
        $this->databasePath = tempnam(sys_get_temp_dir(), 'cv_db_') ?: '';
        $this->connection   = new Connection($this->databasePath);

        (new Migrator($this->connection, [new CreateContentSchema()]))->migrate();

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

        // Identité éditable.
        (new IdentityRepository($this->connection))->save(
            'Gaëtan Wilbert',
            'Développeur web',
            '1 rue des Tests, 75000 Paris',
            '06 14 59 37 45',
            'gaetan.wilbert@outlook.fr',
            'Résumé de présentation.'
        );

        // Dépôt statique : formations, projets, langues.
        $this->fixturePath = tempnam(sys_get_temp_dir(), 'cv_service_') ?: '';

        $data = [
            'education' => [],
            'projects'  => [
                ['id' => 1, 'nom' => 'Kelyalove', 'description' => 'Plateforme web', 'technologies' => ['PHP 8'], 'lien' => '[À COMPLÉTER]'],
            ],
            'languages' => [],
        ];

        file_put_contents($this->fixturePath, json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    /**
     * Supprime les fichiers temporaires.
     *
     * @return void
     */
    public function tearDown(): void
    {
        // Ferme la connexion SQLite pour libérer le fichier et ses verrous
        // (Windows refuse la suppression d'un fichier encore ouvert).
        if (isset($this->connection)) {
            $this->connection->close();
        }

        foreach ([$this->databasePath, $this->databasePath . '-wal', $this->databasePath . '-shm', $this->fixturePath] as $file) {
            if ($file !== '' && is_file($file)) {
                unlink($file);
            }
        }
    }

    /**
     * Construit le service branché sur la base et le fichier temporaires.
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
            new CvRepository($this->fixturePath),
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
     * La sérialisation complète expose la structure attendue.
     */
    public function testSerialisation(): void
    {
        $array = $this->makeService()->toArray();

        $this->assertTrue(isset($array['identity']), 'La clé « identity » est attendue.');
        $this->assertSame('Gaëtan Wilbert', $array['identity']['nom']);
        $this->assertCount(1, $array['projects']);
        $this->assertSame('Kelyalove', $array['projects'][0]['nom']);
        $this->assertCount(1, $array['hobbies']);
    }
}
