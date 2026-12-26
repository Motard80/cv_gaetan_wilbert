<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : ValidatorTest.php
 *  Rôle     : Tests unitaires du validateur et de ses règles.
 *  Couche   : Tests / Unit
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Tests\TestCase;
use App\Validation\EmailRule;
use App\Validation\LengthRule;
use App\Validation\RequiredRule;
use App\Validation\Validator;

/**
 * Vérifie le comportement du validateur (cas valides et invalides).
 */
final class ValidatorTest extends TestCase
{
    /**
     * Construit un validateur représentatif du formulaire de contact.
     *
     * @return Validator
     */
    private function makeValidator(): Validator
    {
        $validator = new Validator();
        $validator
            ->add('nom', new RequiredRule('nom', 'Le nom est obligatoire.'), new LengthRule('nom', 'Longueur invalide.', 2, 100))
            ->add('email', new RequiredRule('email', "L'e-mail est obligatoire."), new EmailRule('email', "L'e-mail n'est pas valide."))
            ->add('message', new RequiredRule('message', 'Le message est obligatoire.'), new LengthRule('message', 'Longueur invalide.', 10, 5000));

        return $validator;
    }

    /**
     * Un jeu de données valide doit passer sans erreur.
     */
    public function testDonneesValides(): void
    {
        $validator = $this->makeValidator();
        $valid = $validator->validate([
            'nom'     => 'Gaëtan Wilbert',
            'email'   => 'gaetan.wilbert@outlook.fr',
            'message' => 'Bonjour, ceci est un message suffisamment long.',
        ]);

        $this->assertTrue($valid, 'Le jeu de données valide devrait être accepté.');
        $this->assertCount(0, $validator->getErrors(), 'Aucune erreur ne devrait être retournée.');
    }

    /**
     * Les champs vides obligatoires doivent produire une erreur.
     */
    public function testChampsObligatoiresVides(): void
    {
        $validator = $this->makeValidator();
        $valid = $validator->validate(['nom' => '', 'email' => '', 'message' => '']);

        $this->assertFalse($valid, 'Un jeu vide devrait être refusé.');
        $this->assertStringContains('obligatoire', (string) $validator->getError('nom'), 'Le nom devrait être signalé.');
        $this->assertStringContains('obligatoire', (string) $validator->getError('email'), "L'e-mail devrait être signalé.");
    }

    /**
     * Une adresse e-mail invalide doit être rejetée.
     */
    public function testEmailInvalide(): void
    {
        $validator = $this->makeValidator();
        $valid = $validator->validate([
            'nom'     => 'Gaëtan',
            'email'   => 'adresse-invalide',
            'message' => 'Message suffisamment long pour être valide.',
        ]);

        $this->assertFalse($valid, "L'e-mail invalide devrait être refusé.");
        $this->assertSame("L'e-mail n'est pas valide.", $validator->getError('email'));
    }

    /**
     * Une valeur trop courte ou trop longue doit échouer sur la règle de longueur.
     */
    public function testLongueurMinimaleEtMaximale(): void
    {
        $rule = new LengthRule('champ', 'Longueur incorrecte.', 5, 10);

        $this->assertNotNull($rule->validate('abc'), 'Une valeur trop courte devrait échouer.');
        $this->assertNotNull($rule->validate('abcdefghijk'), 'Une valeur trop longue devrait échouer.');
        $this->assertNull($rule->validate('abcde'), 'Une valeur à la borne basse devrait passer.');
        $this->assertNull($rule->validate('abcdefghij'), 'Une valeur à la borne haute devrait passer.');
    }

    /**
     * Une valeur vide ne doit pas déclencher les règles de format/longueur
     * (gérées par la règle « obligatoire »).
     */
    public function testRegleIgnoreValeurVide(): void
    {
        $this->assertNull((new EmailRule('email', 'invalide'))->validate(''), 'Une valeur vide est ignorée par EmailRule.');
        $this->assertNull((new LengthRule('champ', 'invalide', 5, 10))->validate(''), 'Une valeur vide est ignorée par LengthRule.');
    }
}
