/**
 * ============================================================================
 * DEBOUNCE - pomoćna funkcija za odlaganje izvršenja
 * ============================================================================
 *
 * KORIŠĆENJE:
 *   Koristi se u list.js za pretragu korisnika - kada korisnik kuca u polje,
 *   ne šalje se zahtev odmah na svaku promenu, već čeka 300ms od poslednjeg
 *   unosa. Tako izbegavamo previše zahteva ka serveru dok korisnik još kuca.
 *
 * PRIMER:
 *   var pretrazi = debounce(funkcijaZaPretragu, 300);
 *   input.addEventListener('input', pretrazi);  // pretrazi se pozove tek 300ms
 *                                               // nakon što korisnik prestane da kuca
 */

/**
 * Vraća novu funkciju koja poziva originalnu funkciju tek nakon što prođe
 * određeni broj milisekundi od poslednjeg poziva.
 *
 * @param {Function} fn   - Funkcija koju treba odložiti (npr. pretraga)
 * @param {number} wait   - Broj milisekundi čekanja (npr. 300)
 * @returns {Function}    - Nova funkcija koju koristiš umesto originalne
 */
function debounce(fn, wait) {
    var timeoutId;

    return function () {
        var args = arguments;
        var context = this;

        // Otkaži prethodni tajmer ako postoji
        clearTimeout(timeoutId);

        // Postavi novi tajmer - fn će se pozvati tek nakon 'wait' ms
        timeoutId = setTimeout(function () {
            fn.apply(context, args);
        }, wait);
    };
}

// Izvoz za upotrebu u drugim skriptama (list.js učitava ovu pre svoje)
window.UserManager = window.UserManager || {};
window.UserManager.utils = window.UserManager.utils || {};
window.UserManager.utils.debounce = debounce;
