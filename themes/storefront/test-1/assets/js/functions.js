/**
 * Skeleton theme – glavni JavaScript.
 * Mobile menu toggle, inicijalizacija. Prilagodi po potrebi.
 */
(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {
        initMobileNav();
    });

    function initMobileNav() {
        var toggle = document.querySelector('[data-nav-toggle]');
        var menu = document.querySelector('[data-nav-menu]');
        if (!toggle || !menu) return;

        toggle.addEventListener('click', function() {
            menu.classList.toggle('is-open');
        });

        document.addEventListener('click', function(e) {
            if (!toggle.contains(e.target) && !menu.contains(e.target)) {
                menu.classList.remove('is-open');
            }
        });
    }
})();
