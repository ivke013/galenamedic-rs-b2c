/**
 * ============================================================================
 * LISTA KORISNIKA - pretraga i filter
 * ============================================================================
 *
 * STRANICA:  Modules/UserManager/resources/views/users/index.blade.php
 * RUTA:      /admin/users (admin.users.index)
 *
 * ŠTA RADI:
 *   1. Pretraga - dok kucaš u polje, posle 300ms šalje se zahtev i tabela
 *      se osvežava bez reload-a cele stranice
 *   2. Filter - dugmad "Primeni" i "Reset" u dropdown meniju filtriraju
 *      korisnike po ulozi i dvo-faktoru
 *
 * HTML ELEMENTI (svi su u index.blade.php):
 *   - [data-usermanager-users-list]  = glavni kontejner (card)
 *   - #kt_users_search_input         = polje za pretragu
 *   - #kt_users_table_tbody          = tbody tabele sa redovima
 *   - #kt_users_pagination           = div za paginaciju
 *   - #kt_users_search_spinner       = spinner dok se učitava
 *   - [data-kt-user-table-filter="role"]     = select za ulogu
 *   - [data-kt-user-table-filter="status"]   = select za status
 *   - [data-kt-user-table-filter="email-verification"] = select za email verifikaciju
 *   - [data-kt-user-table-filter="created-from"] = datum od
 *   - [data-kt-user-table-filter="created-to"]   = datum do
 *   - [data-kt-user-table-filter="filter"]   = dugme "Primeni"
 *   - [data-kt-user-table-filter="reset"]    = dugme "Reset"
 *   - [data-export-url]                      = URL za export (izvezi filtrirane rezultate)
 *   - [data-usermanager-export]              = excel, csv, pdf - opcije u Export dropdown
 */

(function () {
    'use strict';

    // -------------------------------------------------------------------------
    // KONFIGURACIJA - selektori i konstante
    // -------------------------------------------------------------------------

    /** CSS selektori za DOM elemente (povezani sa HTML u index.blade.php) */
    var SELECTORS = {
        container: '[data-usermanager-users-list]',
        searchInput: '#kt_users_search_input',
        tableBody: '#kt_users_table_tbody',
        pagination: '#kt_users_pagination',
        spinner: '#kt_users_search_spinner',
        filterRole: '[data-kt-user-table-filter="role"]',
        filterStatus: '[data-kt-user-table-filter="status"]',
        filterEmailVerification: '[data-kt-user-table-filter="email-verification"]',
        filterCreatedFrom: '[data-kt-user-table-filter="created-from"]',
        filterCreatedTo: '[data-kt-user-table-filter="created-to"]',
        filterApply: '[data-kt-user-table-filter="filter"]',
        filterReset: '[data-kt-user-table-filter="reset"]',
        filterBadge: '[data-kt-user-table-filter="badge"]',
        filterLabel: '[data-kt-user-table-filter="label"]',
    };

    /** Koliko milisekundi da sačeka od poslednjeg unosa pre slanja zahteva (pretraga) */
    var DEBOUNCE_DELAY = 300;

    // -------------------------------------------------------------------------
    // POMOĆNE FUNKCIJE
    // -------------------------------------------------------------------------

    /**
     * Gradi query string od parametara pretrage i filtera.
     * Primer: { q: 'pera', role: 'admin' } => '?q=pera&role=admin'
     *
     * KORIŠĆENJE: U buildQueryString se prosleđuju vrednosti iz polja i filtera,
     *             rezultat se dodaje na URL za AJAX zahtev (npr. /admin/users?q=pera&role=admin)
     */
    function napraviQueryString(params) {
        var delovi = [];

        if (params.q) {
            delovi.push('q=' + encodeURIComponent(params.q));
        }
        if (params.role) {
            delovi.push('role=' + encodeURIComponent(params.role));
        }
        if (params.status) {
            delovi.push('status=' + encodeURIComponent(params.status));
        }
        if (params.email_verification) {
            delovi.push('email_verification=' + encodeURIComponent(params.email_verification));
        }
        if (params.created_from) {
            delovi.push('created_from=' + encodeURIComponent(params.created_from));
        }
        if (params.created_to) {
            delovi.push('created_to=' + encodeURIComponent(params.created_to));
        }
        if (params.format) {
            delovi.push('format=' + encodeURIComponent(params.format));
        }

        return delovi.length > 0 ? '?' + delovi.join('&') : '';
    }

    /**
     * Šalje AJAX zahtev serveru, prima JSON sa novim redovima i paginacijom,
     * i zamenjuje sadržaj tabele i paginacije bez reload-a stranice.
     *
     * KORIŠĆENJE: Poziva se kad god treba osvežiti listu - na promenu pretrage,
     *             klik na "Primeni" filter, ili "Reset".
     * @param {Function} callback - opciono, poziva se nakon učitavanja (za ažuriranje toolbara)
     */
    function ucitajKorisnike(searchUrl, params, elementi, callback) {
        var url = searchUrl + napraviQueryString(params || {});

        // Prikaži spinner dok čeka odgovor
        if (elementi.spinner) {
            elementi.spinner.classList.remove('d-none');
        }

        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
        })
            .then(function (odgovor) {
                return odgovor.json();
            })
            .then(function (podaci) {
                elementi.tbody.innerHTML = podaci.rows || '';
                elementi.pagination.innerHTML = podaci.pagination || '';

                // Metronic dropdown meni - ponovo inicijalizuj ako je potrebno
                if (typeof KTMenu !== 'undefined') {
                    KTMenu.createInstances();
                }
                if (typeof callback === 'function') {
                    callback(params);
                }
            })
            .catch(function () {
                // Greška mreže - tiho ignoriši (ne prikazuj alert)
            })
            .finally(function () {
                if (elementi.spinner) {
                    elementi.spinner.classList.add('d-none');
                }
            });
    }

    /**
     * Čita vrednosti iz polja pretrage i filtera (uloga, status, email verifikacija, datum).
     * KORIŠĆENJE: Poziva se pre slanja zahteva da bi se poslali ispravni parametri.
     */
    function uzmiParametreFiltera(kontejner, elementi) {
        var selectUloga = kontejner.querySelector(SELECTORS.filterRole);
        var selectStatus = kontejner.querySelector(SELECTORS.filterStatus);
        var selectEmailVerification = kontejner.querySelector(SELECTORS.filterEmailVerification);
        var inputCreatedFrom = kontejner.querySelector(SELECTORS.filterCreatedFrom);
        var inputCreatedTo = kontejner.querySelector(SELECTORS.filterCreatedTo);

        return {
            q: (elementi.input.value || '').trim(),
            role: selectUloga && selectUloga.value ? selectUloga.value : '',
            status: selectStatus && selectStatus.value ? selectStatus.value : '',
            email_verification: selectEmailVerification && selectEmailVerification.value ? selectEmailVerification.value : '',
            created_from: inputCreatedFrom && inputCreatedFrom.value ? inputCreatedFrom.value : '',
            created_to: inputCreatedTo && inputCreatedTo.value ? inputCreatedTo.value : '',
        };
    }

    /**
     * Broji aktivne filtere (bez pretrage q) i ažurira badge na dugmetu + label pored Reset.
     */
    function azurirajFilterIndicator(kontejner, params) {
        var count = 0;
        if (params.role) count++;
        if (params.status) count++;
        if (params.email_verification) count++;
        if (params.created_from) count++;
        if (params.created_to) count++;

        var badge = kontejner.querySelector(SELECTORS.filterBadge);
        var label = kontejner.querySelector(SELECTORS.filterLabel);
        if (badge) {
            if (count > 0) {
                badge.textContent = count;
                badge.classList.remove('d-none');
            } else {
                badge.classList.add('d-none');
            }
        }
        if (label) {
            var template = label.getAttribute('data-count-template') || ':count filter(s)';
            if (count > 0) {
                label.textContent = template.replace(':count', count);
                label.classList.remove('d-none');
            } else {
                label.classList.add('d-none');
            }
        }
    }

    /**
     * Validacija datuma: od ne sme u budućnost; do ne sme pre od datuma, ne sme u budućnost.
     * Vraća { valid: true } ili { valid: false, message: '...' }.
     */
    function validirajDatume(kontejner) {
        var inputFrom = kontejner.querySelector(SELECTORS.filterCreatedFrom);
        var inputTo = kontejner.querySelector(SELECTORS.filterCreatedTo);
        var from = inputFrom && inputFrom.value ? inputFrom.value : '';
        var to = inputTo && inputTo.value ? inputTo.value : '';
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        var todayStr = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');

        var msgFromFuture = kontejner.getAttribute('data-msg-date-from-future') || 'Datum "od" ne sme biti u budućnosti.';
        var msgToFuture = kontejner.getAttribute('data-msg-date-to-future') || 'Datum "do" ne sme biti u budućnosti.';
        var msgToBeforeFrom = kontejner.getAttribute('data-msg-date-to-before-from') || 'Datum "do" ne sme biti pre datuma "od".';
        if (from && from > todayStr) {
            return { valid: false, message: msgFromFuture };
        }
        if (to && to > todayStr) {
            return { valid: false, message: msgToFuture };
        }
        if (from && to && to < from) {
            return { valid: false, message: msgToBeforeFrom };
        }
        return { valid: true };
    }

    // -------------------------------------------------------------------------
    // INICIJALIZACIJA
    // -------------------------------------------------------------------------

    function init() {
        // Pronađi glavni kontejner - card sa data-usermanager-users-list
        var kontejner = document.querySelector(SELECTORS.container);
        if (!kontejner) return;

        // URL za pretragu - čita se iz data-search-url (npr. /admin/users)
        var searchUrl = kontejner.getAttribute('data-search-url');
        if (!searchUrl) return;

        // Pronađi sve potrebne elemente
        var elementi = {
            input: kontejner.querySelector(SELECTORS.searchInput),
            tbody: document.getElementById('kt_users_table_tbody'),
            pagination: document.getElementById('kt_users_pagination'),
            spinner: document.getElementById('kt_users_search_spinner'),
        };

        if (!elementi.input || !elementi.tbody || !elementi.pagination) return;

        // Funkcija koja šalje zahtev sa trenutnim parametrima (validacija datuma se radi na Apply)
        function izvrsiPretragu(skipDateValidation) {
            var params = uzmiParametreFiltera(kontejner, elementi);
            if (!skipDateValidation) {
                var validation = validirajDatume(kontejner);
                if (!validation.valid && typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'warning', title: validation.message });
                    return;
                }
            }
            ucitajKorisnike(searchUrl, params, elementi, function (p) {
                azurirajFilterIndicator(kontejner, p || params);
            });
        }

        // Debounce - izvrsiPretragu se pozove tek 300ms nakon poslednjeg unosa (pretraga bez date validacije)
        var debouncedPretraga;
        if (window.UserManager && window.UserManager.utils && window.UserManager.utils.debounce) {
            debouncedPretraga = window.UserManager.utils.debounce(function () { izvrsiPretragu(true); }, DEBOUNCE_DELAY);
        } else {
            var timer;
            debouncedPretraga = function () {
                clearTimeout(timer);
                timer = setTimeout(function () { izvrsiPretragu(true); }, DEBOUNCE_DELAY);
            };
        }

        // --- DOGAĐAJI ---

        // 1. Pretraga - na svaki unos u polje (sa odlaganjem)
        elementi.input.addEventListener('input', debouncedPretraga);

        // 2. Enter u polju pretrage - odmah pretraži (bez date validacije)
        elementi.input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                izvrsiPretragu(true);
            }
        });

        // 3. Dugme "Primeni" u filter dropdown - validira datume pa pretraži
        var dugmePrimeni = kontejner.querySelector(SELECTORS.filterApply);
        if (dugmePrimeni) {
            dugmePrimeni.addEventListener('click', function () { izvrsiPretragu(false); });
        }

        // 4. Dugme "Reset" - obriši vrednosti filtera i pretraži (bez validacije datuma)
        var dugmeReset = kontejner.querySelector(SELECTORS.filterReset);
        if (dugmeReset) {
            dugmeReset.addEventListener('click', function () {
                var selectUloga = kontejner.querySelector(SELECTORS.filterRole);
                var selectStatus = kontejner.querySelector(SELECTORS.filterStatus);
                var selectEmailVerification = kontejner.querySelector(SELECTORS.filterEmailVerification);
                var inputCreatedFrom = kontejner.querySelector(SELECTORS.filterCreatedFrom);
                var inputCreatedTo = kontejner.querySelector(SELECTORS.filterCreatedTo);
                if (selectUloga) selectUloga.value = '';
                if (selectStatus) selectStatus.value = '';
                if (selectEmailVerification) selectEmailVerification.value = '';
                if (inputCreatedFrom) inputCreatedFrom.value = '';
                if (inputCreatedTo) inputCreatedTo.value = '';
                izvrsiPretragu(true);
            });
        }

        // 4b. Datum "od" / "do": postavi max na danas; kad menja "od", postavi "do" min
        var inputCreatedFrom = kontejner.querySelector(SELECTORS.filterCreatedFrom);
        var inputCreatedTo = kontejner.querySelector(SELECTORS.filterCreatedTo);
        var todayStr = new Date().toISOString().slice(0, 10);
        if (inputCreatedFrom) {
            inputCreatedFrom.setAttribute('max', todayStr);
            inputCreatedFrom.addEventListener('change', function () {
                if (inputCreatedTo) {
                    inputCreatedTo.setAttribute('min', this.value || '');
                    if (inputCreatedTo.value && this.value && inputCreatedTo.value < this.value) {
                        inputCreatedTo.value = this.value;
                    }
                }
            });
        }
        if (inputCreatedTo) {
            inputCreatedTo.setAttribute('max', todayStr);
        }

        // 5. Export dropdown - Excel, CSV, PDF - otvara filtrirane rezultate u novom tabu
        var exportUrl = kontejner.getAttribute('data-export-url');
        if (exportUrl) {
            kontejner.addEventListener('click', function (e) {
                var link = e.target.closest('[data-usermanager-export]');
                if (!link) return;
                e.preventDefault();
                var format = link.getAttribute('data-usermanager-export');
                if (!format) return;
                var params = uzmiParametreFiltera(kontejner, elementi);
                params.format = format;
                var url = exportUrl + napraviQueryString(params);
                window.open(url, '_blank');
            });
        }

        // 6. SweetAlert potvrda za Disable/Enable i Delete (document - KT Menu dropdown je van kontejnera)
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.js-confirm-submit');
            if (!btn) return;
            e.preventDefault();
            e.stopPropagation();
            var form = btn.closest('.js-confirm-form');
            if (!form) return;
            if (typeof Swal === 'undefined') {
                form.submit();
                return;
            }
            var title = form.getAttribute('data-confirm-title') || '';
            var text = form.getAttribute('data-confirm-text') || '';
            var icon = form.getAttribute('data-confirm-icon') || 'question';
            var isDanger = form.hasAttribute('data-confirm-danger');

            Swal.fire({
                title: title,
                text: text,
                icon: icon,
                showCancelButton: true,
                confirmButtonColor: isDanger ? '#d33' : '#3085d6',
                cancelButtonColor: '#6c757d',
                confirmButtonText: form.getAttribute('data-confirm-confirm') || (isDanger ? 'Yes, delete!' : 'Yes'),
                cancelButtonText: form.getAttribute('data-confirm-cancel') || 'Cancel'
            }).then(function (result) {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        }, true);

        // Prikaz broja aktivnih filtera na osnovu trenutnog stanja (npr. kad je stranica učitana sa ?role=admin)
        azurirajFilterIndicator(kontejner, uzmiParametreFiltera(kontejner, elementi));
    }

    // Pokreni kada se stranica učita
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
