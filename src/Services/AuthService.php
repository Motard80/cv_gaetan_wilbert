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
    public const PASSWORD_MIN_LENGTH = 16;

    /**
     * Caractères spéciaux autorisés (ni lettres ni chiffres).
     *
     * Les caractères problématiques dans les interpréteurs de commandes et les
     * guillemets ( $ \ ` ' " ) sont volontairement exclus afin d'éviter toute
     * corruption lors d'un copier-coller vers un terminal ou un fichier de
     * configuration.
     *
     * @var string
     */
    private const SPECIAL_CHARS = '!@#%^&*()-_=+[]{}?.,;:';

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

        // Politique de complexité : longueur + catégories de caractères.
        $complexity = self::validatePasswordComplexity($new);

        if ($complexity !== []) {
            $errors['new'] = implode(' ', $complexity);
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
     * Vérifie qu'un mot de passe respecte la politique de complexité.
     *
     * Exigences : au moins {@see self::PASSWORD_MIN_LENGTH} caractères, dont au
     * minimum une minuscule, une majuscule, un chiffre et un caractère spécial.
     *
     * @param string $password Mot de passe à contrôler.
     *
     * @return array<int, string> Liste des manquements (vide si conforme).
     */
    public static function validatePasswordComplexity(string $password): array
    {
        $errors = [];

        if (mb_strlen($password) < self::PASSWORD_MIN_LENGTH) {
            $errors[] = sprintf('Le mot de passe doit comporter au moins %d caractères.', self::PASSWORD_MIN_LENGTH);
        }

        if (preg_match('/[a-z]/', $password) !== 1) {
            $errors[] = 'Il doit contenir au moins une lettre minuscule.';
        }

        if (preg_match('/[A-Z]/', $password) !== 1) {
            $errors[] = 'Il doit contenir au moins une lettre majuscule.';
        }

        if (preg_match('/[0-9]/', $password) !== 1) {
            $errors[] = 'Il doit contenir au moins un chiffre.';
        }

        if (preg_match('/[' . preg_quote(self::SPECIAL_CHARS, '/') . ']/', $password) !== 1) {
            $errors[] = 'Il doit contenir au moins un caractère spécial.';
        }

        return $errors;
    }

    /**
     * Génère un mot de passe aléatoire conforme à la politique de complexité.
     *
     * Le mot de passe contient au moins une minuscule, une majuscule, un chiffre
     * et un caractère spécial, puis est complété par des caractères aléatoires.
     *
     * @param int $length Longueur souhaitée (au minimum la longueur imposée).
     *
     * @return string Mot de passe conforme.
     */
    public static function generatePassword(int $length = self::PASSWORD_MIN_LENGTH): string
    {
        $lower   = 'abcdefghijkmnopqrstuvwxyz'; // sans 'l' (confusion avec 1/I)
        $upper   = 'ABCDEFGHJKLMNPQRSTUVWXYZ';  // sans 'I' et 'O' (confusion)
        $digits  = '23456789';                  // sans '0' et '1' (confusion)
        $special = self::SPECIAL_CHARS;

        $length = max($length, self::PASSWORD_MIN_LENGTH);
        $pool   = $lower . $upper . $digits . $special;

        // Garantit la présence d'au moins un caractère de chaque catégorie.
        $chars = [
            $lower[random_int(0, strlen($lower) - 1)],
            $upper[random_int(0, strlen($upper) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
            $special[random_int(0, strlen($special) - 1)],
        ];

        // Complète avec des caractères aléatoires pris dans l'ensemble du pool.
        for ($i = count($chars); $i < $length; $i++) {
            $chars[] = $pool[random_int(0, strlen($pool) - 1)];
        }

        // Mélange cryptographiquement sûr (Fisher-Yates) pour ne pas exposer
        // l'ordre fixe des catégories.
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j       = random_int(0, $i);
            $tmp     = $chars[$i];
            $chars[$i] = $chars[$j];
            $chars[$j] = $tmp;
        }

        return implode('', $chars);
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

        // Mot de passe temporaire conforme à la politique de complexité.
        $temporary = self::generatePassword();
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
