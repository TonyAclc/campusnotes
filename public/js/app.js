/**
 * CampusNotes — small progressive-enhancement behaviours.
 * No dependencies; every page stays readable without JS.
 */
(function () {
    'use strict';

    var mobileNavQuery = window.matchMedia('(max-width: 719px)');

    function forEach(list, callback) {
        Array.prototype.forEach.call(list, callback);
    }

    /* Mobile navigation ---------------------------------------------------- */
    function initNavToggle() {
        var navbar = document.querySelector('[data-navbar]');
        var toggle = document.querySelector('[data-nav-toggle]');
        var panel = document.querySelector('[data-nav-panel]');

        if (!navbar || !toggle || !panel) {
            return;
        }

        var iconOpen = toggle.querySelector('[data-icon-open]');
        var iconClose = toggle.querySelector('[data-icon-close]');

        function setOpen(isOpen) {
            navbar.classList.toggle('is-open', isOpen);
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            toggle.setAttribute('aria-label', isOpen ? 'Close menu' : 'Open menu');

            if (iconOpen && iconClose) {
                iconOpen.toggleAttribute('hidden', isOpen);
                iconClose.toggleAttribute('hidden', !isOpen);
            }
        }

        toggle.addEventListener('click', function () {
            setOpen(!navbar.classList.contains('is-open'));
        });

        // Close the panel after following a link.
        panel.addEventListener('click', function (event) {
            if (event.target.closest('a')) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && navbar.classList.contains('is-open')) {
                setOpen(false);
                toggle.focus();
            }
        });

        // Leaving the mobile breakpoint resets the menu so it never reopens unexpectedly.
        mobileNavQuery.addEventListener('change', function (event) {
            if (!event.matches) {
                setOpen(false);
            }
        });
    }

    /* Navbar gets a hairline border once the page is scrolled -------------- */
    function initStickyNav() {
        var navbar = document.querySelector('[data-navbar]');

        if (!navbar) {
            return;
        }

        var update = function () {
            navbar.classList.toggle('is-stuck', window.scrollY > 8);
        };

        update();
        window.addEventListener('scroll', update, { passive: true });
    }

    /* Password show / hide -------------------------------------------------- */
    function initPasswordToggle() {
        forEach(document.querySelectorAll('[data-password-toggle]'), function (button) {
            var input = document.getElementById(button.getAttribute('data-password-toggle'));

            if (!input) {
                return;
            }

            var iconShow = button.querySelector('[data-icon-show]');
            var iconHide = button.querySelector('[data-icon-hide]');

            button.hidden = false;

            button.addEventListener('click', function () {
                var willShow = input.type === 'password';

                input.type = willShow ? 'text' : 'password';
                // The label stays "Show password"; aria-pressed alone carries the state.
                button.setAttribute('aria-pressed', willShow ? 'true' : 'false');

                if (iconShow && iconHide) {
                    iconShow.toggleAttribute('hidden', willShow);
                    iconHide.toggleAttribute('hidden', !willShow);
                }
            });
        });
    }

    /* Inline field errors (shared with settings.js) ------------------------- */
    function setFieldError(input, message) {
        var error = document.getElementById(input.id + '-error');

        if (message) {
            input.setAttribute('aria-invalid', 'true');
        } else {
            input.removeAttribute('aria-invalid');
        }

        if (error) {
            error.textContent = message || '';
        }
    }

    function isValidEmail(value) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value);
    }

    window.CampusNotesForms = {
        setFieldError: setFieldError,
        isValidEmail: isValidEmail,
    };

    /* Login form — interface preview --------------------------------------- */
    function initLoginForm() {
        var form = document.querySelector('[data-login-form]');

        if (!form) {
            return;
        }

        var email = form.querySelector('#email');
        var password = form.querySelector('#password');
        var submit = form.querySelector('[data-login-submit]');
        var submitLabel = form.querySelector('[data-login-submit-label]');
        var alertBox = form.querySelector('[data-login-alert]');
        var alertText = form.querySelector('[data-login-alert-text]');
        var isPreview = form.hasAttribute('data-preview');
        var isBusy = false;

        // The button is rendered disabled so the form can't post without this handler attached.
        submit.disabled = false;

        function showAlert(tone, message) {
            alertBox.classList.toggle('notice--error', tone === 'error');
            alertBox.classList.toggle('notice--preview', tone === 'preview');

            forEach(alertBox.querySelectorAll('[data-alert-icon]'), function (icon) {
                icon.toggleAttribute('hidden', icon.getAttribute('data-alert-icon') !== tone);
            });

            alertText.textContent = message;
            alertBox.hidden = false;
        }

        function hideAlert() {
            alertBox.hidden = true;
            alertText.textContent = '';
        }

        function validate() {
            var errors = [];
            var emailValue = email.value.trim();

            if (emailValue === '') {
                errors.push([email, 'Enter your email address.']);
            } else if (!isValidEmail(emailValue)) {
                errors.push([email, 'Enter a valid email address, like name@example.edu.']);
            } else {
                setFieldError(email, '');
            }

            if (password.value === '') {
                errors.push([password, 'Enter your password.']);
            } else {
                setFieldError(password, '');
            }

            forEach(errors, function (entry) {
                setFieldError(entry[0], entry[1]);
            });

            return errors;
        }

        // aria-disabled (not disabled) keeps focus on the button while it reads "Logging in…".
        function setBusy(busy) {
            isBusy = busy;
            submit.classList.toggle('is-loading', busy);
            submit.setAttribute('aria-disabled', busy ? 'true' : 'false');
            submitLabel.textContent = busy ? 'Logging in…' : 'Log In';
            form.setAttribute('aria-busy', busy ? 'true' : 'false');
            email.readOnly = busy;
            password.readOnly = busy;
        }

        // Returning with the browser's Back button can restore the busy state from the page cache.
        window.addEventListener('pageshow', function (event) {
            if (event.persisted && isBusy) {
                setBusy(false);
            }
        });

        // Clear a field's error as soon as the user fixes it.
        forEach([email, password], function (input) {
            input.addEventListener('input', function () {
                if (input.getAttribute('aria-invalid') === 'true') {
                    var stillInvalid = input === email
                        ? !isValidEmail(input.value.trim())
                        : input.value === '';

                    if (!stillInvalid) {
                        setFieldError(input, '');

                        if (alertBox.classList.contains('notice--error') && !form.querySelector('[aria-invalid="true"]')) {
                            hideAlert();
                        }
                    }
                }
            });
        });

        form.addEventListener('submit', function (event) {
            if (isBusy) {
                event.preventDefault();

                return;
            }

            hideAlert();

            var errors = validate();

            if (errors.length > 0) {
                event.preventDefault();
                showAlert('error', errors.length === 1
                    ? 'Check the highlighted field and try again.'
                    : 'Check the highlighted fields and try again.');
                errors[0][0].focus();

                return;
            }

            if (!isPreview) {
                // The form posts normally; the busy state just stops a second submit while the page loads.
                setBusy(true);

                return;
            }

            // Preview only: nothing is sent or stored, and success is never simulated.
            event.preventDefault();
            setBusy(true);

            window.setTimeout(function () {
                setBusy(false);
                password.value = '';
                // Focus stays on the button so the role="alert" message is read without interruption.
                showAlert('preview', 'You weren’t logged in: sign-in isn’t available in this preview. Nothing was sent or stored.');
            }, 900);
        });
    }

    /* Confirm destructive actions ----------------------------------------- */
    // Forms with data-confirm ask first; without JS they still submit (the server re-checks permissions).
    function initConfirmations() {
        document.addEventListener('submit', function (event) {
            var form = event.target;
            var message = form && form.getAttribute ? form.getAttribute('data-confirm') : null;

            if (message && !window.confirm(message)) {
                event.preventDefault();
            }
        }, true);
    }

    function init() {
        initConfirmations();
        initNavToggle();
        initStickyNav();
        initPasswordToggle();
        initLoginForm();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
