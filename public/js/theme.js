(function () {
    var STORAGE_KEY = 'eventbook-theme';
    var root = document.documentElement;
    var systemThemeQuery = window.matchMedia('(prefers-color-scheme: dark)');

    function normalizeTheme(theme) {
        return theme === 'light' || theme === 'dark' ? theme : null;
    }

    function getStoredTheme() {
        try {
            return normalizeTheme(localStorage.getItem(STORAGE_KEY));
        } catch (error) {
            return null;
        }
    }

    function getSystemTheme() {
        return systemThemeQuery.matches ? 'dark' : 'light';
    }

    function setStoredTheme(theme) {
        try {
            localStorage.setItem(STORAGE_KEY, theme);
        } catch (error) {
            // Storage can be blocked in private mode; skip persistence.
        }
    }

    function updateThemeToggle(theme) {
        var toggle = document.getElementById('themeToggle');
        if (!toggle) {
            return;
        }

        var label = toggle.querySelector('.theme-label');
        var nextTheme = theme === 'dark' ? 'light' : 'dark';

        if (label) {
            label.textContent = nextTheme === 'dark' ? 'Dark' : 'Light';
        }

        toggle.setAttribute('aria-label', 'Switch to ' + nextTheme + ' mode');
    }

    function applyTheme(theme, options) {
        var settings = options || {};
        var resolvedTheme = normalizeTheme(theme) || getSystemTheme();

        if (settings.transition) {
            root.setAttribute('data-theme-transition', 'true');
            window.setTimeout(function () {
                root.removeAttribute('data-theme-transition');
            }, 280);
        }

        root.setAttribute('data-theme', resolvedTheme);
        updateThemeToggle(resolvedTheme);

        if (settings.persist) {
            setStoredTheme(resolvedTheme);
        }
    }

    function initializeThemeToggle() {
        var toggle = document.getElementById('themeToggle');
        if (!toggle) {
            return;
        }

        toggle.addEventListener('click', function () {
            var currentTheme = normalizeTheme(root.getAttribute('data-theme')) || getSystemTheme();
            var nextTheme = currentTheme === 'dark' ? 'light' : 'dark';
            applyTheme(nextTheme, { persist: true, transition: true });
        });
    }

    function initializeRevealAnimations() {
        var targets = Array.prototype.slice.call(document.querySelectorAll('[data-animate]'));

        if (!targets.length) {
            return;
        }

        var prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (prefersReducedMotion || !('IntersectionObserver' in window)) {
            targets.forEach(function (target) {
                target.classList.add('is-visible');
            });
            return;
        }

        targets.forEach(function (target, index) {
            target.classList.add('reveal');
            target.style.setProperty('--reveal-order', String(index % 6));
        });

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.12,
            rootMargin: '0px 0px -8% 0px'
        });

        targets.forEach(function (target) {
            observer.observe(target);
        });
    }

    function syncWithSystemTheme() {
        var storedTheme = getStoredTheme();
        if (storedTheme) {
            return;
        }

        applyTheme(getSystemTheme());
    }

    document.addEventListener('DOMContentLoaded', function () {
        var initialTheme = normalizeTheme(root.getAttribute('data-theme')) || getStoredTheme() || getSystemTheme();
        applyTheme(initialTheme);
        initializeThemeToggle();
        initializeRevealAnimations();

        if (typeof systemThemeQuery.addEventListener === 'function') {
            systemThemeQuery.addEventListener('change', syncWithSystemTheme);
        } else if (typeof systemThemeQuery.addListener === 'function') {
            systemThemeQuery.addListener(syncWithSystemTheme);
        }
    });
})();
