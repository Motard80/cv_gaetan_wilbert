<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : JsonRepositoryTest.php
 *  Rôle     : Tests unitaires des dépôts JSON (lecture / écriture).
 *  Couche   : Tests / Unit
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Models\ContactMessage;
use App\Repositories\ContactMessageRepository;
use App\Repositories\CvRepository;
use App\Tests\TestCase;

/**
 * Vérifie l'accès aux données des dépôts JSON.
 */
final class JsonRepositoryTest extends TestCase
{
    /**
     * Fichier JSON temporaire destiné au CvRepository.
     *
     * @var string
     */
    private string $cvFile = '';

    /**
     * Dossier temporaire destiné au ContactMessageRepository.
     *
     * @var string
     */
    private string $messagesDir = '';

    /**
     * Prépare les emplacements temporaires.
     *
     * @return void
     */
    public function setUp(): void
    {
        $this->cvFile      = tempnam(sys_get_temp_dir(), 'cv_repo_') ?: '';
        $this->messagesDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cv_messages_' . bin2hex(random_bytes(4));
    }

    /**
     * Nettoie les fichiers et dossiers temporaires.
     *
     * @return void
     */
    public function tearDown(): void
    {
        if ($this->cvFile !== '' && is_file($this->cvFile)) {
            unlink($this->cvFile);
        }

        if ($this->messagesDir !== '' && is_dir($this->messagesDir)) {
            foreach (glob($this->messagesDir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($this->messagesDir);
        }
    }

    /**
     * Écriture puis relecture d'un dépôt de type fichier.
     */
    public function testLectureEcritureCv(): void
    {
        $repository = new CvRepository($this->cvFile);

        $saved = $repository->save([
            'profile'     => ['nom' => 'Gaëtan Wilbert'],
            'experiences' => [['id' => 1], ['id' => 2]],
        ]);

        $this->assertTrue($saved, "L'écriture du fichier devrait réussir.");

        $data = $repository->all();
        $this->assertSame('Gaëtan Wilbert', $data['profile']['nom']);
        $this->assertSame(2, $repository->count(), 'Deux expériences sont attendues.');
    }

    /**
     * Un fichier absent doit retourner un tableau vide.
     */
    public function testFichierAbsentRetourneVide(): void
    {
        $repository = new CvRepository($this->cvFile . '_inexistant');

        $this->assertCount(0, $repository->all(), 'Un dépôt vide doit retourner un tableau vide.');
        $this->assertSame(0, $repository->count());
    }

    /**
     * Chaque message est écrit dans un fichier horodaté distinct.
     */
    public function testEnregistrementMessage(): void
    {
        $repository = new ContactMessageRepository($this->messagesDir);

        $message = new ContactMessage('Gaëtan', 'gaetan.wilbert@outlook.fr', 'Sujet', 'Message de test.', '2026-01-01T00:00:00+01:00', '127.0.0.1');
        $saved   = $repository->save($message->toArray());

        $this->assertTrue($saved, "L'enregistrement du message devrait réussir.");
        $this->assertSame(1, $repository->count(), 'Un message est attendu.');

        $all = $repository->all();
        $this->assertCount(1, $all);
        $this->assertSame('gaetan.wilbert@outlook.fr', $all[0]['email']);
    }
}
