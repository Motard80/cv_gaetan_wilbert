/* -----------------------------------------------------------------------------
 *  Fichier  : app.js
 *  Rôle     : Interactions front : thème clair/sombre, menu burger, animations.
 *  Couche   : Public / Assets
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Ce script est chargé dans <head> (sans defer) afin d'appliquer le thème
 *  enregistré avant le premier rendu et d'éviter tout clignotement.
 * -------------------------------------------------------------------------- */

(function () {
    'use strict';

    var STORAGE_KEY = 'cv-theme';

    /**
     * Applique un thème sur l'élément racine.
     * @param {string} theme Thème à appliquer ("dark" ou "light").
     */
    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
    }

    /**
     * Retourne le thème à utiliser au chargement.
     * @returns {string}
     */
    function initialTheme() {
        try {
            var stored = window.localStorage.getItem(STORAGE_KEY);
            if (stored === 'dark' || stored === 'light') {
                return stored;
            }
        } catch (error) {
            // Le stockage peut être indisponible : on retombe sur le défaut.
        }

        return 'dark';
    }

    // Application immédiate du thème (avant le rendu du corps de page).
    applyTheme(initialTheme());

    /**
     * Initialise la bascule de thème.
     */
    function initThemeToggle() {
        var toggle = document.querySelector('.theme-toggle');
        if (!toggle) {
            return;
        }

        var icon = toggle.querySelector('.theme-toggle__icon');

        /**
         * Met à jour l'icône et l'état ARIA du bouton.
         */
        function syncButton() {
            var current = document.documentElement.getAttribute('data-theme');
            toggle.setAttribute('aria-pressed', current === 'light' ? 'true' : 'false');
            if (icon) {
                icon.textContent = current === 'light' ? '☀' : '☾';
            }
        }

        toggle.addEventListener('click', function () {
            var next = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            applyTheme(next);
            try {
                window.localStorage.setItem(STORAGE_KEY, next);
            } catch (error) {
                // Échec silencieux : le thème reste appliqué pour la session.
            }
            syncButton();
        });

        syncButton();
    }

    /**
     * Initialise le menu burger (mobile).
     */
    function initMenu() {
        var toggle = document.querySelector('.nav-toggle');
        var nav = document.querySelector('.site-nav');

        if (!toggle || !nav) {
            return;
        }

        /**
         * Ouvre ou ferme le menu.
         * @param {boolean} open État souhaité.
         */
        function setOpen(open) {
            nav.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Fermer le menu de navigation' : 'Ouvrir le menu de navigation');
        }

        toggle.addEventListener('click', function () {
            setOpen(!nav.classList.contains('is-open'));
        });

        // Fermeture automatique après un clic sur un lien.
        nav.addEventListener('click', function (event) {
            if (event.target.closest('a')) {
                setOpen(false);
            }
        });
    }

    /**
     * Initialise l'apparition des blocs au défilement.
     */
    function initReveal() {
        var elements = document.querySelectorAll('.reveal');

        if (!elements.length) {
            return;
        }

        // Sans IntersectionObserver, on affiche tout immédiatement.
        if (!('IntersectionObserver' in window)) {
            Array.prototype.forEach.call(elements, function (element) {
                element.classList.add('is-visible');
            });
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        Array.prototype.forEach.call(elements, function (element) {
            observer.observe(element);
        });
    }

    // Initialisation après chargement complet du DOM.
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initThemeToggle();
            initMenu();
            initReveal();
        });
    } else {
        initThemeToggle();
        initMenu();
        initReveal();
    }
})();
