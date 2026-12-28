<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : index.php (vue CV)
 *  Rôle     : CV complet en HTML.
 *  Couche   : Views
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

use App\Models\Education;
use App\Models\Experience;
use App\Models\Hobby;
use App\Models\Identity;
use App\Models\Language;
use App\Models\Project;
use App\Models\Skill;
use App\Utils\Sanitizer;

/** @var Identity $identity */
/** @var array<int, Experience> $experiences */
/** @var array<int, Education> $education */
/** @var array<string, array<int, Skill>> $skillsByCategory */
/** @var array<int, Hobby> $hobbies */
/** @var array<int, Project> $projects */
/** @var array<int, Language> $languages */

$e = static fn (?string $value): string => Sanitizer::escape($value);
$ph = static function (?string $value) use ($e): string {
    $text = trim((string) $value);

    return ($text === '' || $text === '[À COMPLÉTER]')
        ? '<span class="placeholder">[À COMPLÉTER]</span>'
        : $e($text);
};
?>
<article class="cv">
    <header class="cv__header reveal">
        <h1 class="cv__name"><?= $ph($identity->getNom()) ?></h1>
        <p class="cv__title"><?= $ph($identity->getTitre()) ?></p>
        <ul class="cv__contact" aria-label="Coordonnées">
            <?php if (trim($identity->getEmail()) !== ''): ?>
                <li><a href="mailto:<?= $e($identity->getEmail()) ?>"><?= $e($identity->getEmail()) ?></a></li>
            <?php endif; ?>
            <?php if (trim($identity->getTelephone()) !== ''): ?>
                <li><a href="tel:<?= $e(str_replace(' ', '', $identity->getTelephone())) ?>"><?= $e($identity->getTelephone()) ?></a></li>
            <?php endif; ?>
            <li><?= $ph($identity->getAdresse()) ?></li>
        </ul>
        <div class="cv__actions">
            <a class="button button--primary" href="/cv/print">Version imprimable</a>
        </div>
    </header>

    <?php if (trim($identity->getResume()) !== ''): ?>
        <section class="section reveal" aria-labelledby="cv-profil">
            <h2 id="cv-profil" class="section__title">Profil</h2>
            <p class="section__text"><?= $ph($identity->getResume()) ?></p>
        </section>
    <?php endif; ?>

    <section class="section reveal" aria-labelledby="cv-experiences">
        <h2 id="cv-experiences" class="section__title">Expériences professionnelles</h2>
        <ol class="timeline timeline--alternate">
            <?php foreach ($experiences as $experience): ?>
                <?php $icon = trim($experience->getIcon()); ?>
                <li class="timeline__item<?= $icon !== '' ? ' timeline__item--icon' : '' ?>">
                    <?php if ($icon !== ''): ?>
                        <span class="timeline__icon" aria-hidden="true"><?= $e($icon) ?></span>
                    <?php endif; ?>
                    <h3 class="timeline__title"><?= $ph($experience->getPoste()) ?></h3>
                    <p class="timeline__meta">
                        <span class="timeline__org"><?= $ph($experience->getEntreprise()) ?></span>
                        <span class="timeline__sep">·</span>
                        <span><?= $ph($experience->getLocalisation()) ?></span>
                        <span class="timeline__sep">·</span>
                        <span class="timeline__dates"><?= $ph($experience->getPeriode()) ?></span>
                    </p>
                    <?php if ($experience->getMissions() !== []): ?>
                        <ul class="bullets">
                            <?php foreach ($experience->getMissions() as $mission): ?>
                                <li><?= $ph($mission) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>

    <section class="section reveal" aria-labelledby="cv-formation">
        <h2 id="cv-formation" class="section__title">Formation</h2>
        <ol class="timeline timeline--alternate">
            <?php foreach ($education as $item): ?>
                <?php $icon = trim($item->getIcon()); ?>
                <li class="timeline__item<?= $icon !== '' ? ' timeline__item--icon' : '' ?>">
                    <?php if ($icon !== ''): ?>
                        <span class="timeline__icon" aria-hidden="true"><?= $e($icon) ?></span>
                    <?php endif; ?>
                    <h3 class="timeline__title"><?= $ph($item->getDiplome()) ?></h3>
                    <p class="timeline__meta">
                        <span class="timeline__org"><?= $ph($item->getEtablissement()) ?></span>
                        <span class="timeline__sep">·</span>
                        <span><?= $ph($item->getLocalisation()) ?></span>
                        <span class="timeline__sep">·</span>
                        <span class="timeline__dates">
                            <?= $ph($item->getDateDebut()) ?> — <?= $item->isEnCours() ? 'En cours' : $ph($item->getDateFin()) ?>
                        </span>
                        <?php if (isset(Education::NIVEAUX[$item->getNiveau()])): ?>
                            <span class="timeline__sep">·</span>
                            <span class="timeline__level"><?= $e($item->getNiveauLibelle()) ?></span>
                        <?php endif; ?>
                    </p>
                    <?php if ($item->getDescription() !== []): ?>
                        <ul class="bullets">
                            <?php foreach ($item->getDescription() as $line): ?>
                                <li><?= $ph((string) $line) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>

    <section class="section reveal" aria-labelledby="cv-competences">
        <h2 id="cv-competences" class="section__title">Compétences</h2>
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

    <?php if ($hobbies !== []): ?>
        <section class="section reveal" aria-labelledby="cv-loisirs">
            <h2 id="cv-loisirs" class="section__title">Centres d'intérêt</h2>
            <ul class="languages">
                <?php foreach ($hobbies as $hobby): ?>
                    <li class="languages__item">
                        <span class="languages__name"><?= $e($hobby->getNom()) ?></span>
                        <span class="languages__level">
                            <?= $e($hobby->getSousCategorieNom() !== '' ? $hobby->getSousCategorieNom() : $hobby->getCategorieNom()) ?>
                        </span>
                        <?php if (trim($hobby->getDescription()) !== ''): ?>
                            <span class="card__text"><?= $e($hobby->getDescription()) ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php if ($projects !== []): ?>
        <section class="section reveal" aria-labelledby="cv-projets">
            <h2 id="cv-projets" class="section__title">Projets</h2>
            <div class="grid grid--projects">
                <?php foreach ($projects as $project): ?>
                    <article class="card card--project">
                        <h3 class="card__title"><?= $e($project->getNom()) ?></h3>
                        <?php if (trim($project->getDescription()) !== ''): ?>
                            <p class="card__text"><?= $e($project->getDescription()) ?></p>
                        <?php endif; ?>
                        <?php if ($project->getTechnologies() !== []): ?>
                            <ul class="tags">
                                <?php foreach ($project->getTechnologies() as $technology): ?>
                                    <li class="tag"><?= $e((string) $technology) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <?php if ($project->hasLien()): ?>
                            <p class="card__link">
                                <a href="<?= $e($project->getLien()) ?>" rel="noopener noreferrer">Voir le projet</a>
                            </p>
                        <?php else: ?>
                            <p class="card__link"><span class="placeholder">Lien à compléter</span></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="section reveal" aria-labelledby="cv-langues">
        <h2 id="cv-langues" class="section__title">Langues</h2>
        <ul class="languages">
            <?php foreach ($languages as $language): ?>
                <li class="languages__item">
                    <span class="languages__name"><?= $ph($language->getNom()) ?></span>
                    <span class="languages__level"><?= $ph($language->getNiveau()) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</article>
