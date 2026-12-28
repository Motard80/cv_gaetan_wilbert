<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : View.php
 *  Rôle     : Moteur de rendu : assemble un layout, une vue et des partials.
 *  Couche   : Core
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Le moteur est volontairement minimal : les vues sont des fichiers PHP natifs
 *  qui n'ont le droit de contenir QUE de l'affichage. Aucune logique métier,
 *  aucune requête SQL n'y figure.
 */

declare(strict_types=1);

namespace App\Core;

use App\Utils\Url;

/**
 * Rendu de vues par composition : la vue produit un contenu HTML, puis le
 * layout englobe ce contenu.
 */
final class View
{
    /**
     * @param string $viewsPath Dossier absolu contenant les vues.
     * @param string $layout    Layout par défaut (chemin relatif au dossier des vues).
     */
    public function __construct(
        private readonly string $viewsPath,
        private readonly string $layout = 'layouts/base',
    ) {
    }

    /**
     * Rend une vue dans un layout et retourne le HTML produit.
     *
     * @param string                $template Vue à rendre (ex. « cv/index »).
     * @param array<string, mixed>  $data     Données transmises à la vue.
     * @param string|null           $layout   Layout à utiliser (null => layout par défaut).
     *
     * @return string HTML final.
     *
     * @throws \RuntimeException Si le fichier de vue est introuvable.
     */
    public function render(string $template, array $data = [], ?string $layout = null): string
    {
        $layout = $layout ?? $this->layout;

        // 1) Rendu de la vue : le résultat est exposé au layout via $content.
        $content        = $this->renderTemplate($template, $data);
        $data['content'] = $content;

        // 2) Rendu du layout qui englobe le contenu.
        $html = $this->renderTemplate($layout, $data);

        // 3) Les vues écrivent des URL absolues à la racine (« /cv »). Si
        //    l'application est servie dans un sous-dossier, on préfixe ces URL
        //    par le chemin de base en une seule passe, sans toucher aux vues.
        return self::prefixRootUrls($html);
    }

    /**
     * Préfixe les URL racine-absolues du HTML par le chemin de base.
     *
     * Concerne uniquement les attributs href, src et action dont la valeur
     * commence par un unique « / » (les URL protocolaires « // », les fragments
     * « #… » et les URL absolues « http(s)://… » ne sont jamais altérés). À la
     * racine (chemin de base vide), le HTML est retourné inchangé.
     *
     * @param string $html HTML produit par le layout.
     *
     * @return string HTML avec URL préfixées.
     */
    private static function prefixRootUrls(string $html): string
    {
        $base = Url::basePath();

        if ($base === '') {
            return $html;
        }

        return (string) preg_replace_callback(
            '#\b(href|src|action)=(["\'])/(?!/)([^"\']*)\2#i',
            static fn (array $m): string => $m[1] . '=' . $m[2] . $base . '/' . $m[3] . $m[2],
            $html
        );
    }

    /**
     * Rend un fichier de vue isolé (sans layout).
     *
     * @param string               $template Vue à rendre.
     * @param array<string, mixed> $data     Données transmises à la vue.
     *
     * @return string HTML produit.
     *
     * @throws \RuntimeException Si le fichier de vue est introuvable.
     */
    public function renderTemplate(string $template, array $data = []): string
    {
        $file = $this->viewsPath . '/' . str_replace('.', '/', $template) . '.php';

        if (!is_file($file)) {
            throw new \RuntimeException(sprintf('Vue introuvable : %s', $template));
        }

        // La mise en tampon capture l'affichage produit par la vue.
        ob_start();
        // Les clés du tableau deviennent des variables locales dans la vue.
        extract($data, EXTR_SKIP);
        require $file;

        return (string) ob_get_clean();
    }
}
