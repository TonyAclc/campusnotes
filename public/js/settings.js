/**
 * CampusNotes — settings page.
 * The forms post normally; this script only previews the theme as soon as it is picked,
 * warns before leaving with unsaved edits, and highlights the section in view.
 */
(function () {
    'use strict';

    function forEach(list, callback) {
        Array.prototype.forEach.call(list, callback);
    }

    /* Theme preview and unsaved-changes warning ------------------------------ */
    function initForms() {
        var forms = document.querySelectorAll('[data-settings-form]');
        var theme = window.CampusNotesTheme;
        var dirty = false;
        var submitting = false;

        forEach(forms, function (form) {
            form.addEventListener('input', function () {
                dirty = true;
            });

            form.addEventListener('change', function (event) {
                dirty = true;

                if (event.target.hasAttribute('data-theme-choice') && theme) {
                    theme.apply(event.target.value);
                }
            });

            form.addEventListener('submit', function () {
                submitting = true;
            });
        });

        window.addEventListener('beforeunload', function (event) {
            if (dirty && !submitting) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    }

    /* Highlights the section in view in the settings navigation -------------- */
    function initSectionNav() {
        var links = document.querySelectorAll('[data-settings-link]');

        if (links.length === 0 || !('IntersectionObserver' in window)) {
            return;
        }

        function setCurrent(id) {
            forEach(links, function (link) {
                if (link.getAttribute('href') === '#' + id) {
                    link.setAttribute('aria-current', 'true');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        }

        var observer = new IntersectionObserver(function (entries) {
            forEach(entries, function (entry) {
                if (entry.isIntersecting) {
                    setCurrent(entry.target.id);
                }
            });
        }, { rootMargin: '-30% 0px -60% 0px' });

        forEach(links, function (link) {
            var section = document.getElementById(link.getAttribute('href').slice(1));

            if (section) {
                observer.observe(section);
            }

            link.addEventListener('click', function () {
                setCurrent(link.getAttribute('href').slice(1));
            });
        });
    }

    function init() {
        initForms();
        initSectionNav();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
