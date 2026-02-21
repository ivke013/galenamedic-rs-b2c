/**
 * Category Utils - Shared utilities and constants
 */
(function(window) {
    'use strict';
    var ANIM_DURATION = 450;
    var DEBOUNCE_SLUG = 500;
    var UNDO_DELAY_MS = 5000;
    var PRODUCTS_PER_PAGE = 10;

    function slugify(s) {
        if (!s) return '';
        var cyrillicMap = {
            'а':'a','б':'b','в':'v','г':'g','д':'d','ђ':'d','е':'e','ж':'z','з':'z',
            'и':'i','ј':'j','к':'k','л':'l','љ':'l','м':'m','н':'n','њ':'n','о':'o',
            'п':'p','р':'r','с':'s','т':'t','ћ':'c','у':'u','ф':'f','х':'h','ц':'c',
            'ч':'c','џ':'d','ш':'s'
        };
        return String(s).toLowerCase()
            .replace(/[\u0400-\u04FF]/g, function(ch) { return cyrillicMap[ch] || ch; })
            .replace(/\s+/g, '-')
            .replace(/[^\w\-]+/g, '')
            .replace(/\-\-+/g, '-')
            .replace(/^-+|-+$/g, '') || 'category';
    }

    function debounce(fn, delay) {
        var timeout;
        return function() {
            var args = arguments, ctx = this;
            clearTimeout(timeout);
            timeout = setTimeout(function() { fn.apply(ctx, args); }, delay);
        };
    }

    window.CategoryUtils = {
        ANIM_DURATION: ANIM_DURATION,
        DEBOUNCE_SLUG: DEBOUNCE_SLUG,
        UNDO_DELAY_MS: UNDO_DELAY_MS,
        PRODUCTS_PER_PAGE: PRODUCTS_PER_PAGE,
        slugify: slugify,
        debounce: debounce
    };
})(window);
