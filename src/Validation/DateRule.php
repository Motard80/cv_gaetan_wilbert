<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : DateRule.php
 *  Rôle     : Règle de validation « date au format AAAA-MM-JJ ».
 *  Couche   : Validation
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  La règle vérifie à la fois le motif et la cohérence du calendrier (une date
 *  comme 2024-02-30 est rejetée). Un champ vide est ignoré ici : la règle
 *  RequiredRule s'en charge le cas échéant.
 */

declare(strict_types=1);

namespace App\Validation;

use DateTimeImmutable;

/**
 * Vérifie qu'un champ contient une date valide au format AAAA-MM-JJ.
 */
final class DateRule extends AbstractRule
{
    /**
     * {@inheritDoc}
     */
    public function validate(mixed $value): ?string
    {
        $date = trim((string) $value);

        // Un champ vide est traité par une autre règle (RequiredRule).
        if ($date === '') {
            return null;
        }

        // Contrôle strict du motif AAAA-MM-JJ.
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return $this->errorMessage();
        }

        // Contrôle de l'existence réelle de la date (mois, jour, année).
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            return $this->errorMessage();
        }

        return null;
    }
}
