<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : SkillReorderTest.php
 *  Rôle     : Tests unitaires du réordonnancement des compétences.
 *  Couche   : Tests / Unit
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Vérifie que les boutons « monter » / « descendre » modifient durablement
 *  l'ordre de la liste : échange avec le voisin immédiat, refus aux extrémités
 *  (premier / dernier) et persistance de l'ordre après relecture en base.
 *
 *  Le test s'appuie sur la base de test MySQL « cvtest » et y applique les
 *  migrations avant chaque cas.
 */

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Database\Connection;
use App\Database\Migrations\AddCategoryMetaAndFormationType;
use App\Database\Migrations\CreateContentSchema;
use App\Database\Migrator;
use App\Models\Skill;
use App\Repositories\CategoryRepository;
use App\Repositories\SkillRepository;
use App\Tests\TestCase;

/**
 * Vérifie le comportement du réordonnancement des compétences.
 */
final class SkillReorderTest extends TestCase
{
    /**
     * Connexion à la base de test MySQL.
     *
     * @var Connection
     */
    private Connection $connection;

    /**
     * Dépôt des compétences branché sur la base de test.
     *
     * @var SkillRepository
     */
    private SkillRepository $skills;

    /**
     * Identifiant de la catégorie de rattachement des compétences de test.
     *
     * @var int
     */
    private int $categoryId;

    /**
     * Prépare une base de test vide, applique le schéma puis crée une catégorie.
     *
     * @return void
     */
    public function setUp(): void
    {
        $this->connection = new Connection('127.0.0.1', 3306, 'cvtest', 'root', '');
        $this->resetSchema();

        (new Migrator($this->connection, [
            new CreateContentSchema(),
            new AddCategoryMetaAndFormationType(),
        ]))->migrate();

        $this->categoryId = (new CategoryRepository($this->connection))->create('Back-end', 'competence', null, 0);
        $this->skills     = new SkillRepository($this->connection);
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
     * L'ajout d'une compétence la place en fin de liste (position MAX + 1).
     */
    public function testAjoutEnFinDeListe(): void
    {
        $ids = $this->seed('A', 'B', 'C');

        $this->assertSame([$ids[0], $ids[1], $ids[2]], $this->orderedIds());
        $this->assertSame([0, 1, 2], $this->orderedPositions());

        $nouveau = $this->skills->create('D', 3, null, $this->categoryId, null);
        $this->assertSame($ids[2] + 1, $nouveau, 'La nouvelle compétence doit être ajoutée en dernier.');
        $this->assertSame([3], [$this->orderedPositions()[3]]);
    }

    /**
     * « Monter » échange la compétence avec celle qui la précède.
     */
    public function testMonterEchangeAvecLePrecedent(): void
    {
        $ids = $this->seed('A', 'B', 'C');

        $this->assertTrue($this->skills->moveUp($ids[2]), 'Le déplacement vers le haut doit réussir.');
        $this->assertSame([$ids[0], $ids[2], $ids[1]], $this->orderedIds());
        $this->assertSame([0, 1, 2], $this->orderedPositions(), 'Les positions doivent rester uniques et continues.');
    }

    /**
     * « Descendre » échange la compétence avec celle qui la suit.
     */
    public function testDescendreEchangeAvecLeSuivant(): void
    {
        $ids = $this->seed('A', 'B', 'C');

        $this->assertTrue($this->skills->moveDown($ids[0]), 'Le déplacement vers le bas doit réussir.');
        $this->assertSame([$ids[1], $ids[0], $ids[2]], $this->orderedIds());
        $this->assertSame([0, 1, 2], $this->orderedPositions());
    }

    /**
     * La première compétence ne peut pas monter : aucun changement.
     */
    public function testPremierNePeutPasMonter(): void
    {
        $ids = $this->seed('A', 'B', 'C');

        $this->assertFalse($this->skills->moveUp($ids[0]), 'Monter la première compétence doit échouer.');
        $this->assertSame([$ids[0], $ids[1], $ids[2]], $this->orderedIds(), 'L’ordre ne doit pas changer.');
    }

    /**
     * La dernière compétence ne peut pas descendre : aucun changement.
     */
    public function testDernierNePeutPasDescendre(): void
    {
        $ids = $this->seed('A', 'B', 'C');

        $this->assertFalse($this->skills->moveDown($ids[2]), 'Descendre la dernière compétence doit échouer.');
        $this->assertSame([$ids[0], $ids[1], $ids[2]], $this->orderedIds(), 'L’ordre ne doit pas changer.');
    }

    /**
     * Un identifiant inconnu ne provoque aucun déplacement.
     */
    public function testIdentifiantInconnu(): void
    {
        $this->seed('A', 'B');

        $this->assertFalse($this->skills->moveUp(999999));
        $this->assertFalse($this->skills->moveDown(999999));
    }

    /**
     * L'ordre obtenu après déplacements est préservé à la relecture en base.
     */
    public function testOrdrePersisteApresRelecture(): void
    {
        $ids = $this->seed('A', 'B', 'C', 'D');

        // D remonte deux fois : A, B, C, D → A, B, D, C → A, D, B, C.
        $this->skills->moveUp($ids[3]);
        $this->skills->moveUp($ids[3]);

        $attendu = [$ids[0], $ids[3], $ids[1], $ids[2]];
        $this->assertSame($attendu, $this->orderedIds());

        // Relecture via une nouvelle instance du dépôt (simule un rechargement).
        $reloaded = new SkillRepository($this->connection);
        $relus    = array_map(
            static fn (Skill $skill): int => (int) $skill->getId(),
            $reloaded->search()
        );

        $this->assertSame($attendu, $relus, 'L’ordre doit être identique après relecture.');
        $this->assertSame([0, 1, 2, 3], array_map(
            static fn (Skill $skill): int => $skill->getPosition(),
            $reloaded->search()
        ), 'Les positions doivent rester uniques et continues.');
    }

    /**
     * Crée une série de compétences et retourne leurs identifiants.
     *
     * @param string ...$noms Noms des compétences, dans l'ordre d'ajout.
     *
     * @return array<int, int> Identifiants créés.
     */
    private function seed(string ...$noms): array
    {
        $ids = [];

        foreach ($noms as $nom) {
            $ids[] = $this->skills->create($nom, 3, null, $this->categoryId, null);
        }

        return $ids;
    }

    /**
     * Retourne les identifiants des compétences dans l'ordre d'affichage.
     *
     * @return array<int, int>
     */
    private function orderedIds(): array
    {
        return array_map(
            static fn (Skill $skill): int => (int) $skill->getId(),
            $this->skills->search()
        );
    }

    /**
     * Retourne les positions des compétences dans l'ordre d'affichage.
     *
     * @return array<int, int>
     */
    private function orderedPositions(): array
    {
        return array_map(
            static fn (Skill $skill): int => $skill->getPosition(),
            $this->skills->search()
        );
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
}
