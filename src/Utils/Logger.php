<?php
/**
 * -----------------------------------------------------------------------------
 *  Fichier  : Logger.php
 *  Rôle     : Journalisation applicative dans un fichier.
 *  Couche   : Utils
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Les erreurs ne sont jamais affichées en production : elles sont écrites ici
 *  (data/logs/app.log) pour analyse ultérieure.
 */

declare(strict_types=1);

namespace App\Utils;

/**
 * Écrit des lignes de journal horodatées dans un fichier.
 */
final class Logger
{
    /**
     * Niveaux de gravité gérés.
     *
     * @var array<int, string>
     */
    private const LEVELS = ['DEBUG', 'INFO', 'WARNING', 'ERROR', 'CRITICAL'];

    /**
     * @param string $filePath Chemin absolu du fichier de journal.
     */
    public function __construct(
        private readonly string $filePath,
    ) {
    }

    /**
     * Journalise un message de niveau DEBUG.
     *
     * @param string               $message Message à journaliser.
     * @param array<string, mixed> $context Contexte additionnel.
     *
     * @return void
     */
    public function debug(string $message, array $context = []): void
    {
        $this->write('DEBUG', $message, $context);
    }

    /**
     * Journalise un message de niveau INFO.
     *
     * @param string               $message Message à journaliser.
     * @param array<string, mixed> $context Contexte additionnel.
     *
     * @return void
     */
    public function info(string $message, array $context = []): void
    {
        $this->write('INFO', $message, $context);
    }

    /**
     * Journalise un message de niveau WARNING.
     *
     * @param string               $message Message à journaliser.
     * @param array<string, mixed> $context Contexte additionnel.
     *
     * @return void
     */
    public function warning(string $message, array $context = []): void
    {
        $this->write('WARNING', $message, $context);
    }

    /**
     * Journalise un message de niveau ERROR.
     *
     * @param string               $message Message à journaliser.
     * @param array<string, mixed> $context Contexte additionnel.
     *
     * @return void
     */
    public function error(string $message, array $context = []): void
    {
        $this->write('ERROR', $message, $context);
    }

    /**
     * Écrit une ligne de journal.
     *
     * @param string               $level   Niveau de gravité.
     * @param string               $message Message à journaliser.
     * @param array<string, mixed> $context Contexte additionnel.
     *
     * @return void
     */
    private function write(string $level, string $message, array $context = []): void
    {
        $level = in_array($level, self::LEVELS, true) ? $level : 'INFO';

        $directory = dirname($this->filePath);
        if (!is_dir($directory)) {
            // Création récursive du dossier de journaux si nécessaire.
            mkdir($directory, 0775, true);
        }

        $line = sprintf(
            "[%s] %s: %s%s%s",
            date('Y-m-d H:i:s'),
            $level,
            $message,
            $context === [] ? '' : ' ' . json_encode($context, JSON_UNESCAPED_UNICODE),
            PHP_EOL
        );

        // Écriture en ajout, sans verrou bloquant (LOCK_EX pour éviter les
        // entrelacements en cas d'accès concurrent).
        @file_put_contents($this->filePath, $line, FILE_APPEND | LOCK_EX);
    }
}
