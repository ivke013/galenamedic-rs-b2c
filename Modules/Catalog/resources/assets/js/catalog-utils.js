/**
 * Catalog Module - Shared Utilities
 * ==================================
 * slugify, debounce, escapeHtml, toast notifications.
 * Used by: categories-index, brands-form, attributes, products.
 */
(function(window) {
    'use strict';

    /** Cyrillic to Latin map for slug generation */
    var CYRILLIC_MAP = {
        'а':'a','б':'b','в':'v','г':'g','д':'d','ђ':'d','е':'e','ж':'z','з':'z',
        'и':'i','ј':'j','к':'k','л':'l','љ':'l','м':'m','н':'n','њ':'n','о':'o',
        'п':'p','р':'r','с':'s','т':'t','ћ':'c','у':'u','ф':'f','х':'h','ц':'c',
        'ч':'c','џ':'d','ш':'s'
    };

    /**
     * Convert string to URL slug (Cyrillic supported).
     * @param {string} s - Input string
     * @param {string} fallback - Fallback when result is empty (default 'slug')
     * @returns {string}
     */
    function slugify(s, fallback) {
        if (!s) return fallback || 'slug';
        return String(s).toLowerCase()
            .replace(/[\u0400-\u04FF]/g, function(ch) { return CYRILLIC_MAP[ch] || ch; })
            .replace(/\s+/g, '-')
            .replace(/[^\w\-]+/g, '')
            .replace(/\-\-+/g, '-')
            .replace(/^-+|-+$/g, '') || (fallback || 'slug');
    }

    /**
     * Debounce function execution.
     * @param {Function} fn - Function to debounce
     * @param {number} delay - Delay in ms
     * @returns {Function}
     */
    function debounce(fn, delay) {
        var timeout;
        return function() {
            var args = arguments, ctx = this;
            clearTimeout(timeout);
            timeout = setTimeout(function() { fn.apply(ctx, args); }, delay);
        };
    }

    /**
     * Escape HTML special characters.
     * @param {string} s - Input string
     * @returns {string}
     */
    function escapeHtml(s) {
        return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    /**
     * Show success toast (SweetAlert2 or alert fallback).
     * @param {string} message
     */
    function showSuccessToast(message) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: message || 'Saved', showConfirmButton: false, timer: 2500, timerProgressBar: true });
        } else {
            alert(message || 'Saved');
        }
    }

    /**
     * Show error toast.
     * @param {string} message
     */
    function showErrorToast(message) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: message || 'Error', showConfirmButton: false, timer: 4000, timerProgressBar: true });
        } else {
            alert(message || 'Error');
        }
    }

    /** Constants (backward compat with category-utils) */
    var ANIM_DURATION = 450;
    var DEBOUNCE_SLUG = 500;
    var UNDO_DELAY_MS = 5000;
    var PRODUCTS_PER_PAGE = 10;

    window.CatalogUtils = {
        slugify: slugify,
        debounce: debounce,
        escapeHtml: escapeHtml,
        showSuccessToast: showSuccessToast,
        showErrorToast: showErrorToast,
        ANIM_DURATION: ANIM_DURATION,
        DEBOUNCE_SLUG: DEBOUNCE_SLUG,
        UNDO_DELAY_MS: UNDO_DELAY_MS,
        PRODUCTS_PER_PAGE: PRODUCTS_PER_PAGE
    };

    /** Legacy alias */
    window.CategoryUtils = window.CategoryUtils || window.CatalogUtils;
})(window);
