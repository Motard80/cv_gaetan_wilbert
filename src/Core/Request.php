<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Request.php
 *  Rôle     : Encapsulation de la requête HTTP entrante.
 *  Couche   : Core
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Les superglobales ne sont jamais utilisées directement ailleurs dans le
 *  code : elles sont capturées ici une seule fois puis exposées via des
 *  accesseurs typés et immuables.
 */

declare(strict_types=1);

namespace App\Core;

use App\Utils\Url;

/**
 * Représente une requête HTTP de façon immuable.
 *
 * Toutes les propriétés sont en lecture seule : une requête, une fois
 * construite, ne peut plus être modifiée. Les paramètres de route (segments
 * dynamiques, ex. l'identifiant d'une ressource) sont injectés par le routeur
 * au moyen de l'accesseur immuable withRouteParams().
 */
final class Request
{
    /**
     * @param string               $method  Verbe HTTP en majuscules.
     * @param string               $path    Chemin normalisé (sans slash final).
     * @param array<string, mixed> $query   Paramètres de la chaîne de requête ($_GET).
     * @param array<string, mixed> $post    Corps du formulaire ($_POST).
     * @param array<string, mixed> $server  Variables serveur ($_SERVER).
     * @param array<string, mixed> $cookies Cookies ($_COOKIE).
     * @param array<string, string> $params Paramètres extraits de la route.
     */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query,
        private readonly array $post,
        private readonly array $server,
        private readonly array $cookies,
        private readonly array $params = [],
    ) {
    }

    /**
     * Construit une requête à partir des superglobales PHP.
     *
     * @return self
     */
    public static function fromGlobals(): self
    {
        $uri  = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) (parse_url($uri, PHP_URL_PATH) ?: '/');

        // Retrait du chemin de base (déploiement en sous-dossier) afin que le
        // routeur raisonne toujours sur des chemins absolus à la racine.
        $base = Url::basePath();
        if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
            $path = substr($path, strlen($base));
        }

        $path = rtrim($path, '/');

        if ($path === '') {
            $path = '/';
        }

        return new self(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            $path,
            $_GET,
            $_POST,
            $_SERVER,
            $_COOKIE,
        );
    }

    /**
     * Retourne une nouvelle requête enrichie des paramètres de route.
     *
     * @param array<string, string> $params Paramètres extraits par le routeur.
     *
     * @return self
     */
    public function withRouteParams(array $params): self
    {
        return new self(
            $this->method,
            $this->path,
            $this->query,
            $this->post,
            $this->server,
            $this->cookies,
            $params,
        );
    }

    /**
     * Retourne le verbe HTTP de la requête.
     *
     * @return string
     */
    public function getMethod(): string
    {
        return $this->method;
    }

    /**
     * Retourne le chemin normalisé de la requête.
     *
     * @return string
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * Indique si la requête est de type POST.
     *
     * @return bool
     */
    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    /**
     * Lit un paramètre de route (segment dynamique).
     *
     * @param string $key     Nom du paramètre (ex. « id »).
     * @param mixed  $default Valeur par défaut si absent.
     *
     * @return mixed
     */
    public function param(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }

    /**
     * Lit un paramètre de route et le convertit en entier.
     *
     * @param string $key     Nom du paramètre.
     * @param int    $default Valeur par défaut si absent ou non numérique.
     *
     * @return int
     */
    public function paramInt(string $key, int $default = 0): int
    {
        $value = $this->params[$key] ?? null;

        return is_numeric($value) ? (int) $value : $default;
    }

    /**
     * Lit un paramètre de la chaîne de requête.
     *
     * @param string $key     Nom du paramètre.
     * @param mixed  $default Valeur par défaut si absent.
     *
     * @return mixed
     */
    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /**
     * Lit un champ du corps de la requête (formulaire).
     *
     * @param string $key     Nom du champ.
     * @param mixed  $default Valeur par défaut si absent.
     *
     * @return mixed
     */
    public function post(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    /**
     * Lit un champ en privilégiant le corps de la requête puis la query string.
     *
     * @param string $key     Nom du champ.
     * @param mixed  $default Valeur par défaut si absent.
     *
     * @return mixed
     */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $this->query[$key] ?? $default;
    }

    /**
     * Retourne l'ensemble des champs du corps de la requête.
     *
     * @return array<string, mixed>
     */
    public function allPost(): array
    {
        return $this->post;
    }

    /**
     * Retourne l'ensemble des paramètres de la chaîne de requête.
     *
     * @return array<string, mixed>
     */
    public function allQuery(): array
    {
        return $this->query;
    }

    /**
     * Retourne l'adresse IP de l'appelant.
     *
     * @return string
     */
    public function getIp(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    /**
     * Lit une en-tête HTTP par son nom.
     *
     * @param string $name Nom de l'en-tête (ex. « Content-Type »).
     *
     * @return string|null Valeur de l'en-tête ou null si absente.
     */
    public function getHeader(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));

        return isset($this->server[$key]) ? (string) $this->server[$key] : null;
    }
}
