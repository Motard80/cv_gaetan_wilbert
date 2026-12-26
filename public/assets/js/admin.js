/* -----------------------------------------------------------------------------
 *  Fichier  : admin.js
 *  Rôle     : Interactions de l'interface d'administration.
 *  Couche   : Public / Assets
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Ce script (chargé en différé) apporte trois comportements :
 *    - l'ouverture / fermeture de la barre latérale sur mobile ;
 *    - le filtrage dynamique des listes dépendantes (catégorie → sous-catégorie,
 *      module → catégorie parente) dans les formulaires et les filtres ;
 *    - la désactivation automatique de la date de fin lorsqu'une expérience
 *      est marquée « en cours ».
 * -------------------------------------------------------------------------- */

(function () {
    'use strict';

    /**
     * Masque les options d'une liste qui ne correspondent pas à une valeur.
     *
     * Les options dépourvues de l'attribut de référence (ex. l'entrée
     * « — Sélectionner — ») restent toujours visibles.
     *
     * @param {HTMLSelectElement} select    Liste à filtrer.
     * @param {string}            attribute Nom de l'attribut de référence (sans « data- »).
     * @param {string}            value     Valeur attendue (chaîne vide = tout afficher).
     */
    function filterOptions(select, attribute, value) {
        var options = select.options;

        for (var i = 0; i < options.length; i++) {
            var option = options[i];
            var reference = option.getAttribute('data-' + attribute);

            if (reference === null) {
                continue;
            }

            var visible = value === '' || reference === value;
            option.hidden = !visible;
            option.disabled = !visible;

            if (!visible && option.selected) {
                option.selected = false;
            }
        }
    }

    /**
     * Initialise les listes dépendantes des formulaires.
     *
     * L'élément source porte `data-category-select` (référence `data-parent`)
     * ou `data-type-select` (référence `data-type`) ; la liste cible est
     * désignée par `data-child-select="<identifiant>"`.
     */
    function initDependentSelects() {
        var sources = document.querySelectorAll('[data-category-select], [data-type-select]');

        Array.prototype.forEach.call(sources, function (select) {
            var target = select.getAttribute('data-child-target');

            if (!target) {
                return;
            }

            var child = document.querySelector('[data-child-select="' + target + '"]');

            if (!child) {
                return;
            }

            var attribute = select.hasAttribute('data-type-select') ? 'type' : 'parent';

            function sync() {
                filterOptions(child, attribute, select.value);
            }

            select.addEventListener('change', sync);
            sync();
        });
    }

    /**
     * Initialise les filtres de liste (formulaires de recherche GET).
     *
     * La liste parente porte `data-filter-parent="<clé>"`, la liste enfant
     * `data-filter-child="<clé>"` : les deux partagent la même clé.
     */
    function initFilterSelects() {
        var sources = document.querySelectorAll('[data-filter-parent]');

        Array.prototype.forEach.call(sources, function (select) {
            var key = select.getAttribute('data-filter-parent');
            var child = document.querySelector('[data-filter-child="' + key + '"]');

            if (!child) {
                return;
            }

            function sync() {
                filterOptions(child, 'parent', select.value);
            }

            select.addEventListener('change', sync);
            sync();
        });
    }

    /**
     * Désactive la date de fin lorsque l'expérience est marquée « en cours ».
     *
     * La case porte `data-current-toggle="<nom du champ>"`, le champ visé
     * `data-end-date`.
     */
    function initCurrentToggle() {
        var toggles = document.querySelectorAll('[data-current-toggle]');

        Array.prototype.forEach.call(toggles, function (checkbox) {
            var name = checkbox.getAttribute('data-current-toggle');
            var field = document.querySelector('[data-end-date]') || document.querySelector('[name="' + name + '"]');

            if (!field) {
                return;
            }

            function sync() {
                field.disabled = checkbox.checked;
            }

            checkbox.addEventListener('change', sync);
            sync();
        });
    }

    /**
     * Initialise la barre latérale mobile (ouverture / fermeture).
     */
    function initSidebar() {
        var burger = document.querySelector('.admin-burger');
        var sidebar = document.getElementById('admin-sidebar');

        if (!burger || !sidebar) {
            return;
        }

        var overlay = document.createElement('div');
        overlay.className = 'admin-overlay';
        document.body.appendChild(overlay);

        /**
         * Applique l'état ouvert / fermé.
         *
         * @param {boolean} open État souhaité.
         */
        function setOpen(open) {
            sidebar.classList.toggle('is-open', open);
            overlay.classList.toggle('is-visible', open);
            burger.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        burger.addEventListener('click', function () {
            setOpen(!sidebar.classList.contains('is-open'));
        });

        overlay.addEventListener('click', function () {
            setOpen(false);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        });

        sidebar.addEventListener('click', function (event) {
            if (event.target.closest('a')) {
                setOpen(false);
            }
        });
    }

    /**
     * Point d'entrée : initialise tous les comportements.
     */
    function init() {
        initSidebar();
        initDependentSelects();
        initFilterSelects();
        initCurrentToggle();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
