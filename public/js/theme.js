/**
 * CampusNotes — theme bootstrap.
 * Loaded synchronously in <head> so a saved theme applies before first paint.
 * Signed-in pages carry the account's theme (data-theme-account); guests use the browser's saved choice.
 * Only the theme name ("dark" or "light") is ever written to localStorage.
 */
(function () {
    'use strict';

    var storageKey = 'campusnotes-theme';
    var root = document.documentElement;
    var themeColors = { dark: '#0b0b0d', light: '#f6f6f8' };

    function isTheme(value) {
        return value === 'dark' || value === 'light';
    }

    function current() {
        return root.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
    }

    function apply(theme) {
        if (!isTheme(theme)) {
            return;
        }

        root.setAttribute('data-theme', theme);

        var meta = document.querySelector('meta[name="theme-color"]');

        if (meta) {
            meta.setAttribute('content', themeColors[theme]);
        }
    }

    function stored() {
        try {
            var value = window.localStorage.getItem(storageKey);

            return isTheme(value) ? value : null;
        } catch (error) {
            return null;
        }
    }

    function save(theme) {
        if (!isTheme(theme)) {
            return false;
        }

        try {
            window.localStorage.setItem(storageKey, theme);

            return true;
        } catch (error) {
            return false;
        }
    }

    root.classList.add('js');

    var savedTheme = stored();

    if (root.hasAttribute('data-theme-account')) {
        // Signed in: the theme saved on the account wins, and is remembered here for the login pages.
        apply(current());
        save(current());
    } else if (savedTheme) {
        apply(savedTheme);
    }

    window.CampusNotesTheme = {
        current: current,
        apply: apply,
        stored: stored,
        save: save,
    };
})();
