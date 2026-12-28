/* -----------------------------------------------------------------------------
 *  Fichier  : admin.js
 *  Rôle     : Interactions de l'interface d'administration.
 *  Couche   : Public / Assets
 *  Auteur   : Gaëtan Wilbert
 * -----------------------------------------------------------------------------
 *
 *  Ce script (chargé en différé) apporte plusieurs comportements :
 *    - l'ouverture / fermeture de la barre latérale sur mobile ;
 *    - le filtrage dynamique des listes dépendantes (catégorie → sous-catégorie,
 *      module → catégorie parente) dans les formulaires et les filtres ;
 *    - la désactivation automatique de la date de fin lorsqu'une expérience
 *      est marquée « en cours » ;
 *    - la validation côté client des listes déroulantes obligatoires (les
 *      formulaires étant marqués « novalidate », la validation native du
 *      navigateur est rétablie pour les listes qui le requièrent) ;
 *    - le réordonnancement des listes (boutons monter / descendre) par appels
 *      AJAX, avec animation des lignes et retour visuel.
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
     * Valide les listes déroulantes obligatoires avant l'envoi du formulaire.
     *
     * Les formulaires d'administration portent l'attribut « novalidate » : la
     * validation native du navigateur est donc neutralisée. Cette fonction la
     * rétablit pour les listes qui portent « data-required-select » : tant
     * qu'aucune valeur n'est sélectionnée, l'envoi est bloqué et le champ est
     * signalé comme invalide, avec un message affiché sous celui-ci.
     */
    function initRequiredSelects() {
        var selects = document.querySelectorAll('select[data-required-select]');

        Array.prototype.forEach.call(selects, function (select) {
            var form = select.form;

            if (!form) {
                return;
            }

            var field = select.closest('.field');
            var error = field ? field.querySelector('.field__error') : null;

            if (!error) {
                error = document.createElement('p');
                error.className = 'field__error';
                error.hidden = true;
                error.textContent = select.getAttribute('data-required-select') || 'Veuillez sélectionner une valeur.';

                if (field) {
                    field.appendChild(error);
                }
            }

            function validate() {
                var valid = select.value !== '';

                if (field) {
                    field.classList.toggle('field--invalid', !valid);
                }

                error.hidden = valid;
                select.setAttribute('aria-invalid', valid ? 'false' : 'true');

                return valid;
            }

            select.addEventListener('change', function () {
                if (field && field.classList.contains('field--invalid')) {
                    validate();
                }
            });

            form.addEventListener('submit', function (event) {
                if (!validate()) {
                    event.preventDefault();
                    select.focus();
                }
            });
        });
    }

    /**
     * Affiche un message éphémère (toast) en bas de page.
     *
     * @param {string} message Texte à afficher.
     * @param {string} type    « success » ou « error ».
     */
    function showToast(message, type) {
        var container = document.getElementById('admin-toasts');

        if (!container) {
            container = document.createElement('div');
            container.id = 'admin-toasts';
            container.className = 'admin-toasts';
            container.setAttribute('role', 'status');
            container.setAttribute('aria-live', 'polite');
            document.body.appendChild(container);
        }

        var isError = type === 'error';
        var toast = document.createElement('div');
        toast.className = 'admin-toast admin-toast--' + (isError ? 'error' : 'success');
        toast.setAttribute('role', isError ? 'alert' : 'status');

        var icon = document.createElement('span');
        icon.className = 'admin-toast__icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = isError ? '✖' : '✔';

        var text = document.createElement('p');
        text.className = 'admin-toast__text';
        text.textContent = message;

        toast.appendChild(icon);
        toast.appendChild(text);
        container.appendChild(toast);

        // Entrée animée (une trame plus tard pour déclencher la transition).
        window.requestAnimationFrame(function () {
            toast.classList.add('is-visible');
        });

        // Sortie puis retrait du DOM.
        window.setTimeout(function () {
            toast.classList.remove('is-visible');
            window.setTimeout(function () {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 300);
        }, 3200);
    }

    /**
     * Anime le déplacement vertical des lignes après réorganisation (FLIP).
     *
     * Les positions sont mesurées avant la mutation du DOM, puis chaque ligne
     * est « inversée » (translate) avant d'être ramenée à sa place : le
     * navigateur interpole alors fluidement l'écart.
     *
     * @param {HTMLElement} tbody  Corps du tableau concerné.
     * @param {Map}         before Positions mesurées avant déplacement.
     */
    function animateRows(tbody, before) {
        var rows = Array.prototype.slice.call(tbody.children);
        var moved = [];

        rows.forEach(function (row) {
            var first = before.get(row);

            if (!first) {
                return;
            }

            var last = row.getBoundingClientRect();
            var dx = first.left - last.left;
            var dy = first.top - last.top;

            if (dx === 0 && dy === 0) {
                return;
            }

            row.style.transition = 'none';
            row.style.transform = 'translate(' + dx + 'px, ' + dy + 'px)';
            moved.push(row);
        });

        if (moved.length === 0) {
            return;
        }

        // Force un recalcul du style (reflow) avant de lancer l'animation.
        void tbody.offsetHeight;

        moved.forEach(function (row) {
            row.style.transition = 'transform 300ms ease';
            row.style.transform = '';
        });

        window.setTimeout(function () {
            moved.forEach(function (row) {
                row.style.transition = '';
                row.style.transform = '';
            });
        }, 340);
    }

    /**
     * Initialise le réordonnancement d'une liste (boutons monter / descendre).
     *
     * Le tableau porte « data-reorder-list », le conteneur « data-reorder-csrf »
     * (jeton CSRF). Chaque bouton porte « data-move » (up / down) et
     * « data-url ». Le déplacement est enregistré côté serveur (AJAX), puis la
     * ligne est déplacée dans le DOM et les boutons des extrémités recalculés.
     */
    function initReorder() {
        var table = document.querySelector('[data-reorder-list]');

        if (!table) {
            return;
        }

        var tbody = table.tBodies[0];
        var wrap = table.closest('[data-reorder-csrf]');
        var csrf = wrap ? wrap.getAttribute('data-reorder-csrf') : '';

        if (!tbody) {
            return;
        }

        var busy = false;

        /** Recalcule l'état des boutons aux extrémités (désactivation). */
        function refreshExtremities() {
            var rows = Array.prototype.slice.call(tbody.children);

            rows.forEach(function (row, index) {
                var up = row.querySelector('.order-btn[data-move="up"]');
                var down = row.querySelector('.order-btn[data-move="down"]');

                if (up) {
                    up.disabled = index === 0;
                }

                if (down) {
                    down.disabled = index === rows.length - 1;
                }
            });
        }

        /** Verrouille / déverrouille visuellement les contrôles pendant l'appel. */
        function setBusy(state) {
            Array.prototype.forEach.call(table.querySelectorAll('.order-btn'), function (btn) {
                btn.classList.toggle('is-busy', state);

                if (state) {
                    btn.setAttribute('aria-busy', 'true');
                } else {
                    btn.removeAttribute('aria-busy');
                }
            });
        }

        tbody.addEventListener('click', function (event) {
            var button = event.target.closest('.order-btn');

            if (!button || button.disabled || busy) {
                return;
            }

            var row = button.closest('tr');
            var direction = button.getAttribute('data-move');
            var url = button.getAttribute('data-url');

            if (!row || !url) {
                return;
            }

            // Mesure des positions avant mutation (base de l'animation FLIP).
            var before = new Map();
            Array.prototype.slice.call(tbody.children).forEach(function (r) {
                before.set(r, r.getBoundingClientRect());
            });

            busy = true;
            setBusy(true);
            row.classList.add('is-moving');

            fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: '_csrf=' + encodeURIComponent(csrf)
            }).then(function (response) {
                return response.json().catch(function () {
                    return null;
                }).then(function (data) {
                    return { ok: response.ok, data: data };
                });
            }).then(function (result) {
                if (!result.ok || !result.data || result.data.success !== true) {
                    var message = result.data && result.data.message
                        ? result.data.message
                        : 'Le déplacement a échoué. Merci de réessayer.';
                    showToast(message, 'error');

                    return;
                }

                // Mutation du DOM : échange avec le voisin immédiat.
                if (direction === 'up' && row.previousElementSibling) {
                    tbody.insertBefore(row, row.previousElementSibling);
                } else if (direction === 'down' && row.nextElementSibling) {
                    tbody.insertBefore(row.nextElementSibling, row);
                }

                animateRows(tbody, before);
                refreshExtremities();
                showToast(result.data.message || 'Ordre mis à jour.', 'success');
            }).catch(function () {
                showToast('Impossible de contacter le serveur.', 'error');
            }).finally(function () {
                busy = false;
                setBusy(false);

                // La mise en évidence persiste le temps de l'animation.
                window.setTimeout(function () {
                    row.classList.remove('is-moving');
                }, 500);
            });
        });

        refreshExtremities();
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
        initRequiredSelects();
        initReorder();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
