<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : print.php (vue Version imprimable)
 *  Rôle     : Version imprimable du CV (optimisée pour l'export PDF).
 *  Couche   : Views
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Cette page est mise en page pour l'impression via la feuille print.css
 *  (fond blanc, texte noir, navigation masquée).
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
<article class="cv cv--print">
    <header class="cv__header">
        <h1 class="cv__name"><?= $ph($identity->getNom()) ?></h1>
        <p class="cv__title"><?= $ph($identity->getTitre()) ?></p>
        <ul class="cv__contact" aria-label="Coordonnées">
            <?php if (trim($identity->getEmail()) !== ''): ?>
                <li><?= $e($identity->getEmail()) ?></li>
            <?php endif; ?>
            <?php if (trim($identity->getTelephone()) !== ''): ?>
                <li><?= $e($identity->getTelephone()) ?></li>
            <?php endif; ?>
            <li><?= $ph($identity->getAdresse()) ?></li>
        </ul>
        <p class="print-hint">Utilisez « Imprimer » (Ctrl+P) puis « Enregistrer au format PDF ».</p>
    </header>

    <?php if (trim($identity->getResume()) !== ''): ?>
        <section class="section">
            <h2 class="section__title">Profil</h2>
            <p class="section__text"><?= $ph($identity->getResume()) ?></p>
        </section>
    <?php endif; ?>

    <section class="section">
        <h2 class="section__title">Expériences professionnelles</h2>
        <ol class="timeline">
            <?php foreach ($experiences as $experience): ?>
                <?php $icon = trim($experience->getIcon()); ?>
                <li class="timeline__item<?= $icon !== '' ? ' timeline__item--icon' : '' ?>">
                    <?php if ($icon !== ''): ?>
                        <span class="timeline__icon" aria-hidden="true"><?= $e($icon) ?></span>
                    <?php endif; ?>
                    <h3 class="timeline__title"><?= $ph($experience->getPoste()) ?></h3>
                    <p class="timeline__meta">
                        <?= $ph($experience->getEntreprise()) ?>
                        · <?= $ph($experience->getLocalisation()) ?>
                        · <?= $ph($experience->getPeriode()) ?>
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

    <section class="section">
        <h2 class="section__title">Formation</h2>
        <ol class="timeline">
            <?php foreach ($education as $item): ?>
                <?php $icon = trim($item->getIcon()); ?>
                <li class="timeline__item<?= $icon !== '' ? ' timeline__item--icon' : '' ?>">
                    <?php if ($icon !== ''): ?>
                        <span class="timeline__icon" aria-hidden="true"><?= $e($icon) ?></span>
                    <?php endif; ?>
                    <h3 class="timeline__title"><?= $ph($item->getDiplome()) ?></h3>
                    <p class="timeline__meta">
                        <?= $ph($item->getEtablissement()) ?>
                        · <?= $ph($item->getLocalisation()) ?>
                        · <?= $ph($item->getDateDebut()) ?> — <?= $item->isEnCours() ? 'En cours' : $ph($item->getDateFin()) ?>
                        <?php if (isset(Education::NIVEAUX[$item->getNiveau()])): ?>
                            · <?= $e($item->getNiveauLibelle()) ?>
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

    <section class="section">
        <h2 class="section__title">Compétences</h2>
        <ul class="print-skills">
            <?php foreach ($skillsByCategory as $categorie => $skills): ?>
                <li>
                    <strong><?= $e($categorie) ?> :</strong>
                    <?= $e(implode(', ', array_map(static fn (Skill $s): string => $s->getNom(), $skills))) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <?php if ($hobbies !== []): ?>
        <section class="section">
            <h2 class="section__title">Centres d'intérêt</h2>
            <ul class="print-projects">
                <?php foreach ($hobbies as $hobby): ?>
                    <li>
                        <strong><?= $e($hobby->getNom()) ?></strong><?php if (trim($hobby->getDescription()) !== ''): ?> — <?= $e($hobby->getDescription()) ?><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php if ($projects !== []): ?>
        <section class="section">
            <h2 class="section__title">Projets</h2>
            <ul class="print-projects">
                <?php foreach ($projects as $project): ?>
                    <li>
                        <strong><?= $e($project->getNom()) ?></strong> — <?= $e($project->getDescription()) ?>
                        (<?= $e(implode(', ', array_map('strval', $project->getTechnologies()))) ?>)
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <section class="section">
        <h2 class="section__title">Langues</h2>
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
