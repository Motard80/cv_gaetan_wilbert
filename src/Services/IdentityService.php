<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : IdentityService.php
 *  Rôle     : Logique métier des informations d'identité.
 *  Couche   : Services
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Ce module gère l'adresse postale, le numéro de téléphone et l'adresse
 *  e-mail affichés sur le site public. Chaque champ est validé (format
 *  e-mail, format téléphone, obligatoires) avant enregistrement, afin que les
 *  modifications soient immédiatement et sûrement répercutées sur le site.
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\Identity;
use App\Repositories\IdentityRepository;
use App\Utils\Sanitizer;

/**
 * Orchestre la gestion des informations d'identité.
 */
final class IdentityService
{
    /**
     * @param IdentityRepository $identity Dépôt de la ligne unique d'identité.
     */
    public function __construct(
        private readonly IdentityRepository $identity,
    ) {
    }

    /**
     * Retourne l'identité courante.
     *
     * @return Identity
     */
    public function get(): Identity
    {
        return $this->identity->get();
    }

    /**
     * Valide et enregistre les informations d'identité.
     *
     * @param array<string, mixed> $data Données brutes du formulaire.
     *
     * @return array{success: bool, errors: array<string, string>}
     */
    public function save(array $data): array
    {
        $nom       = Sanitizer::text((string) ($data['nom'] ?? ''));
        $titre     = Sanitizer::text((string) ($data['titre'] ?? ''));
        $adresse   = Sanitizer::text((string) ($data['adresse'] ?? ''));
        $telephone = Sanitizer::text((string) ($data['telephone'] ?? ''));
        $email     = Sanitizer::text((string) ($data['email'] ?? ''));
        $resume    = Sanitizer::text((string) ($data['resume'] ?? ''));

        $errors = [];

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 120) {
            $errors['nom'] = 'Le nom doit comporter entre 2 et 120 caractères.';
        }

        if (mb_strlen($titre) > 150) {
            $errors['titre'] = 'L’intitulé de poste ne peut dépasser 150 caractères.';
        }

        // Adresse postale : obligatoire.
        if (mb_strlen($adresse) < 5 || mb_strlen($adresse) > 255) {
            $errors['adresse'] = 'L’adresse postale est obligatoire (5 à 255 caractères).';
        }

        // Téléphone : obligatoire et de format plausible.
        if ($telephone === '') {
            $errors['telephone'] = 'Le numéro de téléphone est obligatoire.';
        } elseif (!$this->isValidPhone($telephone)) {
            $errors['telephone'] = 'Le numéro de téléphone n’est pas valide.';
        }

        // Adresse e-mail : obligatoire et de format valide.
        if ($email === '') {
            $errors['email'] = 'L’adresse e-mail est obligatoire.';
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'L’adresse e-mail n’est pas valide.';
        }

        if (mb_strlen($resume) > 2000) {
            $errors['resume'] = 'Le résumé ne peut dépasser 2000 caractères.';
        }

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        $this->identity->save($nom, $titre, $adresse, $telephone, $email, $resume);

        return ['success' => true, 'errors' => []];
    }

    /**
     * Vérifie la plausibilité d'un numéro de téléphone.
     *
     * @param string $phone Numéro à contrôler.
     *
     * @return bool
     */
    private function isValidPhone(string $phone): bool
    {
        if (preg_match('/^[0-9+().\- ]+$/', $phone) !== 1) {
            return false;
        }

        $digits = preg_replace('/\D/', '', $phone) ?? '';

        return strlen($digits) >= 8 && strlen($digits) <= 15;
    }
}
