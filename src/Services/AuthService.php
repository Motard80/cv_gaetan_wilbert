<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : AuthService.php
 *  Rôle     : Authentification et gestion de session de l'administration.
 *  Couche   : Services
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le service garantit que :
 *    - les mots de passe ne sont jamais stockés ni comparés en clair
 *      (password_hash / password_verify) ;
 *    - la session est ouverte avec des attributs de cookie sûrs (HttpOnly,
 *      SameSite) ;
 *    - un changement de mot de passe peut être imposé à la première connexion.
 *
 *  Aucune requête SQL n'est écrite ici : toute la persistance est déléguée au
 *  dépôt AdminUserRepository.
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\AdminUser;
use App\Repositories\AdminUserRepository;
use App\Utils\Sanitizer;

/**
 * Service d'authentification de l'interface d'administration.
 */
final class AuthService
{
    /**
     * Clé de session mémorisant l'identifiant de l'administrateur connecté.
     *
     * @var string
     */
    private const SESSION_KEY = '_admin_id';

    /**
     * Longueur minimale exigée pour un mot de passe.
     *
     * @var int
     */
    private const PASSWORD_MIN_LENGTH = 10;

    /**
     * @param AdminUserRepository $users Dépôt des comptes administrateurs.
     */
    public function __construct(
        private readonly AdminUserRepository $users,
    ) {
    }

    /**
     * Vérifie les identifiants et ouvre la session en cas de succès.
     *
     * @param string $email    Adresse e-mail saisie.
     * @param string $password Mot de passe saisi.
     *
     * @return array{success: bool, errors: array<string, string>}
     */
    public function attempt(string $email, string $password): array
    {
        $email    = Sanitizer::text($email);
        $password = (string) $password;

        if ($email === '' || $password === '') {
            return [
                'success' => false,
                'errors'  => ['credentials' => 'Merci de renseigner votre adresse e-mail et votre mot de passe.'],
            ];
        }

        $user = $this->users->findByEmail($email);

        // Comparaison à temps constant : password_verify s'en charge. Le
        // message reste identique que l'e-mail existe ou non (pas d'énumération
        // des comptes).
        if ($user === null || !password_verify($password, $user->getPasswordHash())) {
            return [
                'success' => false,
                'errors'  => ['credentials' => 'Identifiants incorrects.'],
            ];
        }

        $this->startSession();
        // Nouvel identifiant de session après authentification (anti-fixation).
        session_regenerate_id(true);
        $_SESSION[self::SESSION_KEY] = $user->getId();

        if ($user->getId() !== null) {
            $this->users->touchLastLogin($user->getId());
        }

        return ['success' => true, 'errors' => []];
    }

    /**
     * Ferme la session de l'administrateur.
     *
     * @return void
     */
    public function logout(): void
    {
        $this->startSession();
        unset($_SESSION[self::SESSION_KEY]);
        session_regenerate_id(true);
    }

    /**
     * Indique si un administrateur est connecté.
     *
     * @return bool
     */
    public function isAuthenticated(): bool
    {
        $this->startSession();

        return isset($_SESSION[self::SESSION_KEY]) && $this->current() !== null;
    }

    /**
     * Retourne l'administrateur connecté, s'il existe.
     *
     * @return AdminUser|null
     */
    public function current(): ?AdminUser
    {
        $this->startSession();

        $id = $_SESSION[self::SESSION_KEY] ?? null;

        if (!is_int($id) && !is_numeric($id)) {
            return null;
        }

        return $this->users->find((int) $id);
    }

    /**
     * Indique si le changement de mot de passe est imposé.
     *
     * @return bool
     */
    public function mustChangePassword(): bool
    {
        $user = $this->current();

        return $user !== null && $user->mustChangePassword();
    }

    /**
     * Change le mot de passe de l'administrateur connecté.
     *
     * @param string $current  Mot de passe actuel.
     * @param string $new      Nouveau mot de passe.
     * @param string $confirme Confirmation du nouveau mot de passe.
     *
     * @return array{success: bool, errors: array<string, string>}
     */
    public function changePassword(string $current, string $new, string $confirme): array
    {
        $user = $this->current();

        if ($user === null || $user->getId() === null) {
            return ['success' => false, 'errors' => ['current' => 'Session expirée, merci de vous reconnecter.']];
        }

        $errors = [];

        if (!password_verify($current, $user->getPasswordHash())) {
            $errors['current'] = 'Le mot de passe actuel est incorrect.';
        }

        if (mb_strlen($new) < self::PASSWORD_MIN_LENGTH) {
            $errors['new'] = sprintf('Le nouveau mot de passe doit comporter au moins %d caractères.', self::PASSWORD_MIN_LENGTH);
        }

        if ($new !== $confirme) {
            $errors['confirme'] = 'La confirmation ne correspond pas au nouveau mot de passe.';
        }

        if ($new === $current && $new !== '') {
            $errors['new'] = 'Le nouveau mot de passe doit être différent de l’actuel.';
        }

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        $hash = password_hash($new, PASSWORD_DEFAULT);
        $this->users->updatePassword($user->getId(), $hash, false);

        return ['success' => true, 'errors' => []];
    }

    /**
     * Crée le compte d'administration initial s'il n'en existe aucun.
     *
     * @param string $email Adresse e-mail du compte à créer.
     *
     * @return string|null Mot de passe temporaire généré, ou null si un compte existe déjà.
     */
    public function provisionIfEmpty(string $email): ?string
    {
        if ($this->users->count() > 0) {
            return null;
        }

        // Mot de passe temporaire : 16 caractères aléatoires lisibles.
        $temporary = bin2hex(random_bytes(8));
        $hash      = password_hash($temporary, PASSWORD_DEFAULT);

        $this->users->create($email, $hash, true);

        return $temporary;
    }

    /**
     * Ouvre la session avec des attributs de cookie sûrs.
     *
     * @return void
     */
    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'httponly' => true,
                'samesite' => 'Lax',
                'lifetime' => 0,
            ]);
            session_start();
        }
    }
}
