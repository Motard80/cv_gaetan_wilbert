<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : EducationServiceTest.php
 *  Rôle     : Tests unitaires du niveau de formation (module Formation).
 *  Couche   : Tests / Unit
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Vérifie l'ajout du champ « niveau » : création, modification, validation
 *  (obligatoire et valeur autorisée), filtrage multi-niveaux et reprise des
 *  enregistrements existants (valeur « non renseigné »).
 *
 *  Vérifie également le statut « en cours » : sélection à la création, mise à
 *  jour, désactivation de la date de fin, filtrage et calcul de la progression.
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
use App\Models\Education;
use App\Repositories\CategoryRepository;
use App\Repositories\EducationCategoryRepository;
use App\Repositories\EducationRepository;
use App\Services\EducationService;
use App\Tests\TestCase;

/**
 * Vérifie le comportement du champ « niveau » des formations.
 */
final class EducationServiceTest extends TestCase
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
    private EducationService $service;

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

        $this->service = new EducationService(
            new EducationRepository($this->connection),
            new EducationCategoryRepository($this->connection),
            new CategoryRepository($this->connection),
        );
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
     * Construit un jeu de données de formulaire.
     *
     * @param string $niveau  Niveau sélectionné.
     * @param string $diplome Intitulé du diplôme.
     * @param string $enCours Valeur du statut « en cours » ('' ou '1').
     *
     * @return array<string, string>
     */
    private function payload(string $niveau, string $diplome = 'Licence Informatique', string $enCours = ''): array
    {
        return [
            'diplome'       => $diplome,
            'etablissement' => 'Université de Test',
            'localisation'  => 'Paris',
            'date_debut'    => '2018',
            'date_fin'      => '2021',
            'en_cours'      => $enCours,
            'niveau'        => $niveau,
            'description'   => "Détail 1\nDétail 2",
        ];
    }

    /**
     * Une formation créée avec un niveau valide doit le conserver.
     */
    public function testCreationAvecNiveau(): void
    {
        $result = $this->service->save(null, $this->payload('rncp6'));

        $this->assertTrue($result['success']);
        $this->assertSame([], $result['errors']);

        $formations = $this->service->list();
        $this->assertCount(1, $formations);
        $this->assertSame('rncp6', $formations[0]->getNiveau());
        $this->assertStringContains('Niveau 6', $formations[0]->getNiveauLibelle());
    }

    /**
     * Le niveau est obligatoire : une valeur vide est rejetée.
     */
    public function testNiveauObligatoire(): void
    {
        $result = $this->service->save(null, $this->payload(''));

        $this->assertFalse($result['success']);
        $this->assertTrue(isset($result['errors']['niveau']));
        $this->assertCount(0, $this->service->list());
    }

    /**
     * Toute valeur hors de la liste autorisée est rejetée côté serveur.
     */
    public function testNiveauNonAutoriseRejete(): void
    {
        $result = $this->service->save(null, $this->payload('valeur_inconnue'));

        $this->assertFalse($result['success']);
        $this->assertTrue(isset($result['errors']['niveau']));
        $this->assertCount(0, $this->service->list());
    }

    /**
     * La modification du niveau d'une formation existante est persistée.
     */
    public function testModificationDuNiveau(): void
    {
        $this->service->save(null, $this->payload('debutant'));
        $formation = $this->service->list()[0];

        $result = $this->service->save($formation->getId(), $this->payload('expert'));

        $this->assertTrue($result['success']);

        $updated = $this->service->find($formation->getId());
        $this->assertNotNull($updated);
        $this->assertSame('expert', $updated->getNiveau());
    }

    /**
     * Le filtre multi-niveaux ne retourne que les formations correspondantes.
     */
    public function testFiltreMultiNiveaux(): void
    {
        $this->service->save(null, $this->payload('debutant', 'Formation A'));
        $this->service->save(null, $this->payload('rncp6', 'Formation B'));
        $this->service->save(null, $this->payload('rncp7', 'Formation C'));

        $filtered = $this->service->list(['niveau' => ['debutant', 'rncp6']]);

        $this->assertCount(2, $filtered);

        $niveaux = array_map(static fn (Education $item): string => $item->getNiveau(), $filtered);
        $this->assertTrue(in_array('debutant', $niveaux, true));
        $this->assertTrue(in_array('rncp6', $niveaux, true));
        $this->assertFalse(in_array('rncp7', $niveaux, true));
    }

    /**
     * Le filtre par niveau se combine à la recherche plein texte.
     */
    public function testFiltreNiveauEtRechercheTexte(): void
    {
        $this->service->save(null, $this->payload('rncp6', 'Licence Informatique'));
        $this->service->save(null, $this->payload('rncp7', 'Master Informatique'));

        $filtered = $this->service->list(['q' => 'Licence', 'niveau' => ['rncp6']]);

        $this->assertCount(1, $filtered);
        $this->assertSame('Licence Informatique', $filtered[0]->getDiplome());
    }

    /**
     * Les enregistrements antérieurs à la colonne « niveau » reçoivent la
     * valeur « non renseigné » et restent affichables et filtrables.
     */
    public function testNiveauNonRenseignePourEnregistrementExistant(): void
    {
        $this->connection->execute(
            'INSERT INTO education (diplome, etablissement, localisation, date_debut, date_fin, description)
             VALUES (:diplome, :etablissement, :localisation, :date_debut, :date_fin, :description)',
            [
                'diplome'       => 'Ancienne formation',
                'etablissement' => 'Lycée',
                'localisation'  => 'Lyon',
                'date_debut'    => '2010',
                'date_fin'      => '2012',
                'description'   => '',
            ]
        );

        $formations = $this->service->list();
        $this->assertCount(1, $formations);
        $this->assertSame(Education::NIVEAU_NON_RENSEIGNE, $formations[0]->getNiveau());
        $this->assertSame(Education::NIVEAU_NON_RENSEIGNE_LIBELLE, $formations[0]->getNiveauLibelle());

        // Le filtre « non renseigné » doit retrouver cette formation.
        $filtered = $this->service->list(['niveau' => [Education::NIVEAU_NON_RENSEIGNE]]);
        $this->assertCount(1, $filtered);
    }

    /**
     * Une formation créée avec le statut « en cours » est persistée comme telle,
     * sa date de fin est vidée et sa progression est calculée.
     */
    public function testCreationEnCours(): void
    {
        $result = $this->service->save(null, $this->payload('rncp6', 'Formation en cours', '1'));

        $this->assertTrue($result['success']);
        $this->assertSame([], $result['errors']);

        $formations = $this->service->list();
        $this->assertCount(1, $formations);
        $this->assertTrue($formations[0]->isEnCours());
        $this->assertSame('', $formations[0]->getDateFin());
        $this->assertStringContains('En cours', $formations[0]->getPeriode());
        $this->assertStringContains('Depuis', $formations[0]->getProgression());
    }

    /**
     * Le statut « en cours » peut être activé puis désactivé : la modification
     * est persistée et la date de fin est de nouveau conservée à la désactivation.
     */
    public function testModificationDuStatut(): void
    {
        $this->service->save(null, $this->payload('rncp6'));
        $formation = $this->service->list()[0];
        $this->assertFalse($formation->isEnCours());

        // Passage en « en cours » : la date de fin est ignorée.
        $this->service->save($formation->getId(), $this->payload('rncp6', 'Licence Informatique', '1'));
        $enCours = $this->service->find($formation->getId());
        $this->assertNotNull($enCours);
        $this->assertTrue($enCours->isEnCours());
        $this->assertSame('', $enCours->getDateFin());

        // Retour à « terminée » : la date de fin est de nouveau enregistrée.
        $this->service->save($formation->getId(), $this->payload('rncp6'));
        $terminee = $this->service->find($formation->getId());
        $this->assertNotNull($terminee);
        $this->assertFalse($terminee->isEnCours());
        $this->assertSame('2021', $terminee->getDateFin());
    }

    /**
     * Le filtre par statut ne retourne que les formations correspondantes.
     */
    public function testFiltreStatut(): void
    {
        $this->service->save(null, $this->payload('rncp6', 'Formation terminée'));
        $this->service->save(null, $this->payload('rncp7', 'Formation en cours', '1'));

        $enCours = $this->service->list(['en_cours' => '1']);
        $this->assertCount(1, $enCours);
        $this->assertSame('Formation en cours', $enCours[0]->getDiplome());

        $terminees = $this->service->list(['en_cours' => '0']);
        $this->assertCount(1, $terminees);
        $this->assertSame('Formation terminée', $terminees[0]->getDiplome());
    }

    /**
     * Le filtre par statut se combine à la recherche plein texte et au niveau.
     */
    public function testFiltreStatutCombine(): void
    {
        $this->service->save(null, $this->payload('rncp6', 'Licence Informatique', '1'));
        $this->service->save(null, $this->payload('rncp7', 'Master Informatique', '1'));
        $this->service->save(null, $this->payload('rncp6', 'Licence Physique'));

        $filtered = $this->service->list(['q' => 'Informatique', 'niveau' => ['rncp6'], 'en_cours' => '1']);

        $this->assertCount(1, $filtered);
        $this->assertSame('Licence Informatique', $filtered[0]->getDiplome());
    }

    /**
     * L'icône est enregistrée, restituée, et une valeur trop longue est rejetée.
     */
    public function testIconeFormation(): void
    {
        $payload         = $this->payload('rncp6');
        $payload['icon'] = '🎓';

        $result = $this->service->save(null, $payload);

        $this->assertTrue($result['success']);
        $this->assertSame('🎓', $this->service->list()[0]->getIcon());

        // Une icône dépassant 8 caractères est refusée côté serveur.
        $payload['icon'] = 'trop-longue';
        $invalid         = $this->service->save(null, $payload);

        $this->assertFalse($invalid['success']);
        $this->assertTrue(isset($invalid['errors']['icon']));
    }
}
