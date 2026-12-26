<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : ContactService.php
 *  Rôle     : Logique métier du formulaire de contact (validation, anti-spam,
 *             persistance).
 *  Couche   : Services
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le service centralise la validation serveur, la protection anti-spam
 *  (pot de miel) et l'enregistrement des messages. Il ne renvoie jamais
 *  d'e-mail : aucun SMTP n'est configuré.
 */

declare(strict_types=1);

namespace App\Services;

use App\Contracts\RepositoryInterface;
use App\Models\ContactMessage;
use App\Utils\Logger;
use App\Validation\EmailRule;
use App\Validation\LengthRule;
use App\Validation\RequiredRule;
use App\Validation\Validator;

/**
 * Traite les soumissions du formulaire de contact.
 */
final class ContactService
{
    /**
     * Nom du champ « pot de miel » invisible destiné à piéger les robots.
     *
     * @var string
     */
    private const HONEYPOT_FIELD = 'site_web';

    /**
     * @param RepositoryInterface $repository Dépôt d'enregistrement des messages.
     * @param Logger              $logger     Journal applicatif.
     */
    public function __construct(
        private readonly RepositoryInterface $repository,
        private readonly Logger $logger,
    ) {
    }

    /**
     * Valide puis enregistre un message de contact.
     *
     * @param array<string, mixed> $data Données brutes du formulaire.
     * @param string               $ip   Adresse IP de l'expéditeur.
     *
     * @return array{success: bool, errors: array<string, string>, values: array<string, string>, message?: ContactMessage}
     */
    public function submit(array $data, string $ip = ''): array
    {
        // 1) Recomposition des valeurs brutes (pour réaffichage éventuel).
        $values = [
            'nom'     => (string) ($data['nom'] ?? ''),
            'email'   => (string) ($data['email'] ?? ''),
            'sujet'   => (string) ($data['sujet'] ?? ''),
            'message' => (string) ($data['message'] ?? ''),
        ];

        // 2) Protection anti-spam : un robot remplit tous les champs visibles
        //    ou non du DOM, y compris le pot de miel masqué.
        if (trim((string) ($data[self::HONEYPOT_FIELD] ?? '')) !== '') {
            $this->logger->warning('Soumission rejetée : pot de miel rempli', ['ip' => $ip]);

            return [
                'success' => false,
                'errors'  => ['_global' => "Votre message n'a pas pu être envoyé. Merci de réessayer."],
                'values'  => $values,
            ];
        }

        // 3) Validation serveur complète.
        $validator = new Validator();
        $validator
            ->add('nom', new RequiredRule('nom', 'Le nom est obligatoire.'), new LengthRule('nom', 'Le nom doit contenir entre 2 et 100 caractères.', 2, 100))
            ->add('email', new RequiredRule('email', "L'adresse e-mail est obligatoire."), new EmailRule('email', "L'adresse e-mail n'est pas valide."))
            ->add('sujet', new RequiredRule('sujet', 'Le sujet est obligatoire.'), new LengthRule('sujet', 'Le sujet doit contenir entre 3 et 150 caractères.', 3, 150))
            ->add('message', new RequiredRule('message', 'Le message est obligatoire.'), new LengthRule('message', 'Le message doit contenir entre 10 et 5000 caractères.', 10, 5000));

        if (!$validator->validate($values)) {
            return [
                'success' => false,
                'errors'  => $validator->getErrors(),
                'values'  => $values,
            ];
        }

        // 4) Construction de l'entité et persistance.
        $message = new ContactMessage(
            trim($values['nom']),
            trim($values['email']),
            trim($values['sujet']),
            trim($values['message']),
            date('c'),
            $ip,
        );

        if (!$this->repository->save($message->toArray())) {
            $this->logger->error('Échec de l’enregistrement du message de contact', ['ip' => $ip]);

            return [
                'success' => false,
                'errors'  => ['_global' => "Une erreur est survenue lors de l'enregistrement. Merci de réessayer plus tard."],
                'values'  => $values,
            ];
        }

        $this->logger->info('Nouveau message de contact enregistré', ['email' => $values['email']]);

        return [
            'success' => true,
            'errors'  => [],
            'values'  => [],
            'message' => $message,
        ];
    }
}
