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
 *   - [data-kt-user-table-filter="two-step"] = select za dvo-faktor
 *   - [data-kt-user-table-filter="filter"]   = dugme "Primeni"
 *   - [data-kt-user-table-filter="reset"]    = dugme "Reset"
 *   - [data-kt-user-table-toolbar="base"]    = Filter, Export, Add User (prikazuje se kad nema selektovanih)
 *   - [data-kt-user-table-toolbar="selected"]= X Selected, Delete Selected (prikazuje se kad ima selektovanih)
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
        filterTwoStep: '[data-kt-user-table-filter="two-step"]',
        filterApply: '[data-kt-user-table-filter="filter"]',
        filterReset: '[data-kt-user-table-filter="reset"]',
        toolbarBase: '[data-kt-user-table-toolbar="base"]',
        toolbarSelected: '[data-kt-user-table-toolbar="selected"]',
        selectedCount: '[data-kt-user-table-select="selected_count"]',
        table: '#kt_table_users',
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
        if (params.two_step) {
            delovi.push('two_step=' + encodeURIComponent(params.two_step));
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
                    callback();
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
     * Ažurira vidljivost toolbara: kad su redovi selektovani, skriva Filter/Export/Add User
     * i prikazuje "X Selected" + "Delete Selected" na tom mestu.
     * KORIŠĆENJE: Poziva se kad se promeni checkbox u tabeli ili nakon AJAX osvežavanja.
     */
    function azurirajToolbar(kontejner) {
        var tabela = kontejner.querySelector(SELECTORS.table);
        var toolbarBase = kontejner.querySelector(SELECTORS.toolbarBase);
        var toolbarSelected = kontejner.querySelector(SELECTORS.toolbarSelected);
        var countSpan = kontejner.querySelector(SELECTORS.selectedCount);

        if (!tabela || !toolbarBase || !toolbarSelected || !countSpan) return;

        var selektovani = tabela.querySelectorAll('tbody input.form-check-input:checked');
        var broj = selektovani.length;

        if (broj > 0) {
            toolbarBase.classList.add('d-none');
            toolbarSelected.classList.remove('d-none');
            countSpan.textContent = broj;
        } else {
            toolbarBase.classList.remove('d-none');
            toolbarSelected.classList.add('d-none');
        }
    }

    /**
     * Čita vrednosti iz polja pretrage i filtera (uloga, dvo-faktor).
     * KORIŠĆENJE: Poziva se pre slanja zahteva da bi se poslali ispravni parametri.
     */
    function uzmiParametreFiltera(kontejner, elementi) {
        var selectUloga = kontejner.querySelector(SELECTORS.filterRole);
        var selectDvoFaktor = kontejner.querySelector(SELECTORS.filterTwoStep);

        return {
            q: (elementi.input.value || '').trim(),
            role: selectUloga && selectUloga.value ? selectUloga.value : '',
            two_step: selectDvoFaktor && selectDvoFaktor.value ? selectDvoFaktor.value : '',
        };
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

        // Funkcija koja šalje zahtev sa trenutnim parametrima
        function izvrsiPretragu() {
            var params = uzmiParametreFiltera(kontejner, elementi);
            ucitajKorisnike(searchUrl, params, elementi, function () {
                azurirajToolbar(kontejner);
            });
        }

        // Debounce - izvrsiPretragu se pozove tek 300ms nakon poslednjeg unosa
        var debouncedPretraga;
        if (window.UserManager && window.UserManager.utils && window.UserManager.utils.debounce) {
            debouncedPretraga = window.UserManager.utils.debounce(izvrsiPretragu, DEBOUNCE_DELAY);
        } else {
            var timer;
            debouncedPretraga = function () {
                clearTimeout(timer);
                timer = setTimeout(izvrsiPretragu, DEBOUNCE_DELAY);
            };
        }

        // --- DOGAĐAJI ---

        // 1. Pretraga - na svaki unos u polje (sa odlaganjem)
        elementi.input.addEventListener('input', debouncedPretraga);

        // 2. Enter u polju pretrage - odmah pretraži
        elementi.input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                izvrsiPretragu();
            }
        });

        // 3. Dugme "Primeni" u filter dropdown - pretraži sa trenutnim filterima
        var dugmePrimeni = kontejner.querySelector(SELECTORS.filterApply);
        if (dugmePrimeni) {
            dugmePrimeni.addEventListener('click', izvrsiPretragu);
        }

        // 4. Dugme "Reset" - obriši vrednosti filtera i pretraži
        var dugmeReset = kontejner.querySelector(SELECTORS.filterReset);
        if (dugmeReset) {
            dugmeReset.addEventListener('click', function () {
                var selectUloga = kontejner.querySelector(SELECTORS.filterRole);
                var selectDvoFaktor = kontejner.querySelector(SELECTORS.filterTwoStep);
                if (selectUloga) selectUloga.value = '';
                if (selectDvoFaktor) selectDvoFaktor.value = '';
                izvrsiPretragu();
            });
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

        // 7. Checkbox u tabeli - kad se selektuje red, prikaži "X Selected" + "Delete Selected"
        //    umesto Filter/Export/Add User (event delegation - radi i posle AJAX osvežavanja)
        //    setTimeout(0) jer Metronic KT check ažurira redove NAKON change eventa - moramo
        //    sačekati da KT završi pa tek onda brojimo (inače "select all" ne radi)
        var tabela = kontejner.querySelector(SELECTORS.table);
        if (tabela) {
            tabela.addEventListener('change', function (e) {
                if (e.target.matches('input.form-check-input')) {
                    setTimeout(function () {
                        azurirajToolbar(kontejner);
                    }, 0);
                }
            });
        }

        // 8. Bulk akcije - Disable, Enable, Assign role, Resend verification, Delete
        (function initBulkActions() {
            var bulkToggleUrl = kontejner.getAttribute('data-bulk-toggle-url');
            var bulkAssignRoleUrl = kontejner.getAttribute('data-bulk-assign-role-url');
            var bulkResendUrl = kontejner.getAttribute('data-bulk-resend-url');
            var bulkDestroyUrl = kontejner.getAttribute('data-bulk-destroy-url');
            var msg = (typeof window.UserManagerBulkMessages !== 'undefined') ? window.UserManagerBulkMessages : {};

            function getSelectedIds() {
                var checkboxes = tabela ? tabela.querySelectorAll('tbody input.form-check-input:checked') : [];
                var ids = [];
                for (var i = 0; i < checkboxes.length; i++) {
                    var val = checkboxes[i].value;
                    if (val && val !== '1') ids.push(val);
                }
                return ids;
            }

            function bulkRequest(url, body, onSuccess) {
                var ids = getSelectedIds();
                if (ids.length === 0) return;

                var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
                var formData = new FormData();
                formData.append('_token', csrf);
                ids.forEach(function (id) { formData.append('ids[]', id); });
                for (var k in body) {
                    if (body.hasOwnProperty(k)) formData.append(k, body[k]);
                }

                fetch(url, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (data.success) {
                            if (typeof onSuccess === 'function') onSuccess(data);
                            var text = data.sent !== undefined ? (msg.bulk_resend_sent || '').replace(':count', data.sent) : (msg.bulk_success || 'OK');
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: text, showConfirmButton: false, timer: 3000, timerProgressBar: true });
                            }
                            izvrsiPretragu();
                        } else {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: data.message || 'Error', showConfirmButton: false, timer: 3000 });
                            }
                        }
                    })
                    .catch(function () {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: 'Request failed', showConfirmButton: false, timer: 3000 });
                        }
                    });
            }

            function runBulk(action, roleName) {
                if (action === 'disable') {
                    Swal.fire({
                        title: msg.confirm_bulk_disable || 'Disable selected users?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: msg.confirm_yes || 'Yes',
                        cancelButtonText: msg.confirm_cancel || 'Cancel'
                    }).then(function (res) {
                        if (res.isConfirmed) bulkRequest(bulkToggleUrl, { action: 'disable' });
                    });
                } else if (action === 'enable') {
                    Swal.fire({
                        title: msg.confirm_bulk_enable || 'Enable selected users?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: msg.confirm_yes || 'Yes',
                        cancelButtonText: msg.confirm_cancel || 'Cancel'
                    }).then(function (res) {
                        if (res.isConfirmed) bulkRequest(bulkToggleUrl, { action: 'enable' });
                    });
                } else if (action === 'assign-role' && roleName) {
                    Swal.fire({
                        title: (msg.confirm_bulk_assign_role || 'Assign role :role?').replace(':role', roleName),
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: msg.confirm_yes || 'Yes',
                        cancelButtonText: msg.confirm_cancel || 'Cancel'
                    }).then(function (res) {
                        if (res.isConfirmed) bulkRequest(bulkAssignRoleUrl, { role: roleName });
                    });
                } else if (action === 'resend-verification') {
                    Swal.fire({
                        title: msg.confirm_bulk_resend_verification || 'Send verification emails?',
                        text: 'This may trigger many emails.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: msg.confirm_yes || 'Yes',
                        cancelButtonText: msg.confirm_cancel || 'Cancel'
                    }).then(function (res) {
                        if (res.isConfirmed) bulkRequest(bulkResendUrl, {});
                    });
                } else if (action === 'delete') {
                    Swal.fire({
                        title: msg.confirm_bulk_delete || 'Delete selected users?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        confirmButtonText: msg.confirm_delete_yes || 'Yes, delete',
                        cancelButtonText: msg.confirm_cancel || 'Cancel'
                    }).then(function (res) {
                        if (res.isConfirmed) bulkRequest(bulkDestroyUrl, {});
                    });
                }
            }

            kontejner.addEventListener('click', function (e) {
                var bulkBtn = e.target.closest('[data-usermanager-bulk]');
                if (bulkBtn) {
                    e.preventDefault();
                    var action = bulkBtn.getAttribute('data-usermanager-bulk');
                    var roleName = bulkBtn.getAttribute('data-role') || null;
                    runBulk(action, roleName);
                    return;
                }
                var delBtn = e.target.closest('[data-kt-user-table-select="delete_selected"]');
                if (delBtn) {
                    e.preventDefault();
                    runBulk('delete');
                }
            });
        })();

        azurirajToolbar(kontejner);
    }

    // Pokreni kada se stranica učita
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
