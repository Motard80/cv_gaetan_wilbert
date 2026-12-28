<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : index.php (vue Accueil)
 *  Rôle     : Page d'accueil : aperçu de l'identité, des compétences et projets.
 *  Couche   : Views
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Experience;
use App\Models\Identity;
use App\Models\Project;
use App\Models\Skill;
use App\Utils\Sanitizer;

/** @var Identity $identity */
/** @var array<string, array<int, Skill>> $skillsByCategory */
/** @var array<int, Project> $projects */
/** @var array<int, Experience> $experiences */

// Helpers d'affichage : $e échappe, $ph met en évidence les champs à compléter.
$e = static fn (?string $value): string => Sanitizer::escape($value);
$ph = static function (?string $value) use ($e): string {
    $text = trim((string) $value);

    return ($text === '' || $text === '[À COMPLÉTER]')
        ? '<span class="placeholder">[À COMPLÉTER]</span>'
        : $e($text);
};
?>
<section class="hero reveal">
    <p class="hero__eyebrow">Bonjour, je suis</p>
    <h1 class="hero__name"><?= $ph($identity->getNom()) ?></h1>
    <p class="hero__title"><?= $ph($identity->getTitre()) ?></p>
    <p class="hero__summary"><?= $ph($identity->getResume()) ?></p>

    <ul class="hero__contact" aria-label="Coordonnées">
        <?php if (trim($identity->getEmail()) !== ''): ?>
            <li>
                <span class="hero__contact-label">E-mail</span>
                <a href="mailto:<?= $e($identity->getEmail()) ?>"><?= $e($identity->getEmail()) ?></a>
            </li>
        <?php endif; ?>
        <?php if (trim($identity->getTelephone()) !== ''): ?>
            <li>
                <span class="hero__contact-label">Téléphone</span>
                <a href="tel:<?= $e(str_replace(' ', '', $identity->getTelephone())) ?>"><?= $e($identity->getTelephone()) ?></a>
            </li>
        <?php endif; ?>
        <li>
            <span class="hero__contact-label">Adresse</span>
            <?= $ph($identity->getAdresse()) ?>
        </li>
    </ul>

    <div class="hero__actions">
        <a class="button button--primary" href="/cv">Consulter le CV</a>
        <a class="button button--ghost" href="/contact">Me contacter</a>
        <a class="button button--ghost" href="/cv/print">Version imprimable</a>
    </div>
</section>

<?php if ($skillsByCategory !== []): ?>
<section class="section reveal" aria-labelledby="accueil-competences">
    <h2 id="accueil-competences" class="section__title">Compétences</h2>
    <div class="grid grid--skills">
        <?php foreach ($skillsByCategory as $categorie => $skills): ?>
            <article class="card card--skill">
                <h3 class="card__title"><?= $e($categorie) ?></h3>
                <ul class="tags">
                    <?php foreach ($skills as $skill): ?>
                        <li class="tag" title="<?= $ph($skill->getNiveauLibelle()) ?>"><?= $e($skill->getNom()) ?></li>
                    <?php endforeach; ?>
                </ul>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($projects !== []): ?>
<section class="section reveal" aria-labelledby="accueil-projets">
    <h2 id="accueil-projets" class="section__title">Projets</h2>
    <div class="grid grid--projects">
        <?php foreach ($projects as $project): ?>
            <article class="card card--project">
                <h3 class="card__title"><?= $e($project->getNom()) ?></h3>
                <p class="card__text"><?= $e($project->getDescription()) ?></p>
                <ul class="tags">
                    <?php foreach ($project->getTechnologies() as $technology): ?>
                        <li class="tag"><?= $e((string) $technology) ?></li>
                    <?php endforeach; ?>
                </ul>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($experiences !== []): ?>
<section class="section reveal" aria-labelledby="accueil-experiences">
    <h2 id="accueil-experiences" class="section__title">Expériences</h2>
    <ol class="timeline timeline--alternate">
        <?php foreach ($experiences as $experience): ?>
            <?php $icon = trim($experience->getIcon()); ?>
            <li class="timeline__item<?= $icon !== '' ? ' timeline__item--icon' : '' ?>">
                <?php if ($icon !== ''): ?>
                    <span class="timeline__icon" aria-hidden="true"><?= $e($icon) ?></span>
                <?php endif; ?>
                <h3 class="timeline__title"><?= $ph($experience->getPoste()) ?></h3>
                <p class="timeline__meta">
                    <?= $ph($experience->getEntreprise()) ?>
                    &middot;
                    <?= $ph($experience->getLocalisation()) ?>
                </p>
            </li>
        <?php endforeach; ?>
    </ol>
    <p class="section__more"><a class="button button--ghost" href="/cv">Voir le CV complet</a></p>
</section>
<?php endif; ?>
