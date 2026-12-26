<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : 500.php
 *  Rôle     : Page d'erreur 500 (erreur interne du serveur).
 *  Couche   : Views
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  En mode debug, la trace de l'exception est affichée ; en production, seul un
 *  message générique est présenté (l'incident reste journalisé dans app.log).
 */

declare(strict_types=1);

use App\Utils\Sanitizer;

/** @var bool $debug Mode debug actif ? */
/** @var \Throwable|null $exception Exception à afficher en mode debug. */
?>
<section class="error-page reveal">
    <p class="error-page__code">500</p>
    <h1 class="error-page__title">Une erreur est survenue</h1>
    <p class="error-page__text">
        Une erreur interne est survenue. L'incident a été enregistré.
    </p>
    <p class="error-page__actions">
        <a class="button button--primary" href="/">Retour à l'accueil</a>
    </p>

    <?php if (!empty($debug) && $exception instanceof \Throwable): ?>
        <details class="error-page__debug" open>
            <summary>Détails techniques (mode développement)</summary>
            <p class="error-page__debug-line">
                <strong><?= Sanitizer::escape($exception::class) ?></strong> :
                <?= Sanitizer::escape($exception->getMessage()) ?>
            </p>
            <p class="error-page__debug-line">
                <?= Sanitizer::escape($exception->getFile()) ?>
                (ligne <?= (int) $exception->getLine() ?>)
            </p>
            <pre class="error-page__trace"><?= Sanitizer::escape($exception->getTraceAsString()) ?></pre>
        </details>
    <?php endif; ?>
</section>
