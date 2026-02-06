/**
 * ============================================================================
 * FLASH TOAST - prikaz jednokratne poruke (success/error) iz sesije
 * ============================================================================
 *
 * Koristi se na stranicama modula UserManager kada Laravel u sesiji ima
 * 'success' ili 'error'. Blade šalje poruku preko data-atributa;
 * ovaj skript ih čita i prikazuje SweetAlert toast, zatim briše atribute
 * da se poruka ne prikaže ponovo (npr. pri Back u browseru).
 *
 * POTREBNO U BLADE-u:
 *   Na nekom elementu (npr. glavni kontejner): data-flash-message="..." data-flash-type="success|error"
 *   Uključiti ovaj fajl: <script src=".../flash-toast.js"></script>
 */

(function () {
    'use strict';

    function pokreni() {
        var el = document.querySelector('[data-flash-message]');
        if (!el) return;

        var msg = el.getAttribute('data-flash-message');
        var type = (el.getAttribute('data-flash-type') || 'success').toLowerCase();
        if (!msg) return;

        // Ukloni atribute odmah da se ne prikaže ponovo
        el.removeAttribute('data-flash-message');
        el.removeAttribute('data-flash-type');

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: type === 'error' ? 'error' : 'success',
                title: msg,
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pokreni);
    } else {
        pokreni();
    }
})();
