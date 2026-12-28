<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : EducationCategoryTest.php
 *  Rôle     : Tests unitaires des catégories et sous-catégories de formations.
 *  Couche   : Tests / Unit
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Vérifie le classement des formations : hiérarchie catégorie / sous-catégorie,
 *  association plusieurs-à-plusieurs, validation des données (doublons, modules
 *  invalides, parents incohérents), filtrage et arborescence de navigation.
 */

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Database\Connection;
use App\Database\Migrations\AddCategoryMetaAndFormationType;
use App\Database\Migrations\AddEducationEnCoursColumn;
use App\Database\Migrations\AddEducationExperienceIconColumn;
use App\Database\Migrations\AddEducationNiveauColumn;
use App\Database\Migrations\CreateContentSchema;
use App\Database\Migrations\CreateEducationCategorySchema;
use App\Database\Migrations\CreateEducationSchema;
use App\Database\Migrator;
use App\Repositories\CategoryRepository;
use App\Repositories\EducationCategoryRepository;
use App\Repositories\EducationRepository;
use App\Services\CategoryService;
use App\Services\EducationService;
use App\Tests\TestCase;

/**
 * Vérifie l'association des formations aux catégories et la navigation.
 */
final class EducationCategoryTest extends TestCase
{
    /**
     * Connexion à la base de test MySQL.
     *
     * @var Connection
     */
    private Connection $connection;

    /**
     * Service des formations branché sur la base de test.
     *
     * @var EducationService
     */
    private EducationService $education;

    /**
     * Service des catégories branché sur la base de test.
     *
     * @var CategoryService
     */
    private CategoryService $categories;

    /**
     * Dépôt des catégories (création directe dans les cas de test).
     *
     * @var CategoryRepository
     */
    private CategoryRepository $categoryRepository;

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
            new AddEducationNiveauColumn(),
            new AddEducationEnCoursColumn(),
            new AddCategoryMetaAndFormationType(),
            new CreateEducationCategorySchema(),
            new AddEducationExperienceIconColumn(),
        ]))->migrate();

        $this->categoryRepository = new CategoryRepository($this->connection);
        $this->education = new EducationService(
            new EducationRepository($this->connection),
            new EducationCategoryRepository($this->connection),
            $this->categoryRepository,
        );
        $this->categories = new CategoryService($this->categoryRepository);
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
     * Crée une catégorie directement dans la base de test.
     *
     * @param string   $nom      Libellé.
     * @param string   $type     Module concerné.
     * @param int|null $parentId Catégorie parente (null pour une racine).
     *
     * @return int Identifiant créé.
     */
    private function category(string $nom, string $type = 'formation', ?int $parentId = null): int
    {
        return $this->categoryRepository->create($nom, $type, $parentId, 0);
    }

    /**
     * Construit un jeu de données de formation.
     *
     * @param string            $diplome      Intitulé du diplôme.
     * @param array<int, mixed> $categorieIds Catégories à associer.
     *
     * @return array<string, mixed>
     */
    private function payload(string $diplome, array $categorieIds = []): array
    {
        return [
            'diplome'       => $diplome,
            'etablissement' => 'Université de Test',
            'localisation'  => 'Paris',
            'date_debut'    => '2018',
            'date_fin'      => '2021',
            'en_cours'      => '',
            'niveau'        => 'rncp6',
            'description'   => '',
            'categorie_ids' => $categorieIds,
        ];
    }

    /**
     * Crée une formation valide et retourne son identifiant.
     *
     * @param string            $diplome      Intitulé du diplôme.
     * @param array<int, mixed> $categorieIds Catégories à associer.
     *
     * @return int
     */
    private function formation(string $diplome, array $categorieIds = []): int
    {
        $result = $this->education->save(null, $this->payload($diplome, $categorieIds));
        $this->assertTrue($result['success']);

        $found = $this->education->list(['q' => $diplome]);
        $this->assertCount(1, $found);

        return (int) $found[0]->getId();
    }

    /**
     * Une formation peut être rattachée à une catégorie et sa sous-catégorie.
     */
    public function testAffectationPlusieursCategories(): void
    {
        $racine = $this->category('Informatique');
        $enfant = $this->category('Développement', 'formation', $racine);

        $id  = $this->formation('Licence Informatique', [$racine, $enfant]);
        $ids = $this->education->selectedCategoryIds($id);

        $this->assertCount(2, $ids);
        $this->assertTrue(in_array($racine, $ids, true));
        $this->assertTrue(in_array($enfant, $ids, true));
    }

    /**
     * Les associations sont résolues pour toute une liste en une seule passe.
     */
    public function testCategoriesResoluesParFormation(): void
    {
        $racine = $this->category('Informatique');

        $a = $this->formation('Formation A', [$racine]);
        $b = $this->formation('Formation B', []);

        $formations = $this->education->list();
        $index      = $this->education->categoriesByEducation($formations);

        $this->assertCount(2, $index);
        $this->assertCount(1, $index[$a]);
        $this->assertCount(0, $index[$b]);
    }

    /**
     * Un identifiant répété n'est enregistré qu'une fois (clé composite).
     */
    public function testDoublonsEcartes(): void
    {
        $racine = $this->category('Informatique');

        $id  = $this->formation('Licence', [$racine, $racine]);
        $ids = $this->education->selectedCategoryIds($id);

        $this->assertCount(1, $ids);
    }

    /**
     * Une catégorie étrangère au module « formation » est rejetée.
     */
    public function testAssociationCategorieNonFormationRejetee(): void
    {
        $competence = $this->category('Langages', 'competence');

        $result = $this->education->save(null, $this->payload('Diplôme X', [$competence]));

        $this->assertFalse($result['success']);
        $this->assertTrue(isset($result['errors']['categorie_ids']));
        $this->assertCount(0, $this->education->list());
    }

    /**
     * Une catégorie inexistante est rejetée (association invalide).
     */
    public function testAssociationCategorieInexistanteRejetee(): void
    {
        $result = $this->education->save(null, $this->payload('Diplôme Y', [99999]));

        $this->assertFalse($result['success']);
        $this->assertTrue(isset($result['errors']['categorie_ids']));
        $this->assertCount(0, $this->education->list());
    }

    /**
     * À la modification, les associations sont remplacées par la sélection.
     */
    public function testRemplacementDesAssociations(): void
    {
        $a = $this->category('Catégorie A');
        $b = $this->category('Catégorie B');

        $id = $this->formation('Diplôme', [$a, $b]);
        $this->assertCount(2, $this->education->selectedCategoryIds($id));

        $this->education->save($id, $this->payload('Diplôme', [$b]));

        $this->assertSame([$b], $this->education->selectedCategoryIds($id));
    }

    /**
     * Filtrer par une catégorie racine inclut ses sous-catégories.
     */
    public function testFiltrageParCategorieRacineElargiAuxEnfants(): void
    {
        $racine = $this->category('Informatique');
        $enfant = $this->category('Développement', 'formation', $racine);

        $this->formation('Formation A', [$enfant]);
        $this->formation('Formation B', []);

        $parRacine = $this->education->list(['categorie_id' => $racine]);
        $this->assertCount(1, $parRacine);
        $this->assertSame('Formation A', $parRacine[0]->getDiplome());

        $parEnfant = $this->education->list(['categorie_id' => $enfant]);
        $this->assertCount(1, $parEnfant);
        $this->assertSame('Formation A', $parEnfant[0]->getDiplome());
    }

    /**
     * L'arborescence de navigation agrège les compteurs (enfants inclus).
     */
    public function testArborescenceNavigation(): void
    {
        $racine = $this->category('Informatique');
        $enfant = $this->category('Développement', 'formation', $racine);

        $this->formation('Formation A', [$enfant]);
        $this->formation('Formation B', [$racine]);

        $tree = $this->education->navigationTree();

        $this->assertCount(1, $tree);
        $this->assertSame(2, $tree[0]['count']);
        $this->assertCount(1, $tree[0]['children']);
        $this->assertSame(1, $tree[0]['children'][0]['count']);
    }

    /**
     * Une catégorie encore associée à une formation n'est pas supprimable.
     */
    public function testSuppressionCategorieUtiliseeRefusee(): void
    {
        $racine = $this->category('Informatique');
        $this->formation('Diplôme', [$racine]);

        $result = $this->categories->delete($racine);

        $this->assertFalse($result['success']);
        $this->assertTrue($result['blockers'] !== []);
    }

    /**
     * Deux catégories de même libellé et de même niveau sont refusées.
     */
    public function testDoublonDeCategorieRefuse(): void
    {
        $this->categories->save(null, ['nom' => 'Informatique', 'type' => 'formation', 'parent_id' => '']);
        $result = $this->categories->save(null, ['nom' => 'Informatique', 'type' => 'formation', 'parent_id' => '']);

        $this->assertFalse($result['success']);
        $this->assertTrue(isset($result['errors']['nom']));
    }

    /**
     * Une sous-catégorie doit partager le module de sa catégorie parente.
     */
    public function testParentDUnAutreModuleRefuse(): void
    {
        $competence = $this->category('Compétences Dev', 'competence');

        $result = $this->categories->save(null, [
            'nom'       => 'Enfant',
            'type'      => 'formation',
            'parent_id' => (string) $competence,
        ]);

        $this->assertFalse($result['success']);
        $this->assertTrue(isset($result['errors']['parent_id']));
    }
}
