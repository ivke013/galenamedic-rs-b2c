/**
 * ============================================================================
 * LISTA KORISNIKA - pretraga, filter i AJAX paginacija
 * ============================================================================
 *
 * STRANICA:  Modules/UserManager/resources/views/users/index.blade.php
 * RUTA:      /admin/users (admin.users.index)
 *
 * ŠTA RADI:
 *   1. Pretraga - dok kucaš u polje, posle 300ms šalje se zahtev i tabela
 *      se osvežava bez reload-a cele stranice
 *   2. Filter - dugmad "Primeni" i "Reset" u dropdown meniju filtriraju
 *      korisnike po ulozi, statusu, datumu itd.
 *   3. AJAX paginacija - klik na broj stranice ili Previous/Next učitava
 *      redove i novu paginaciju preko AJAX-a (bez punog učitavanja stranice)
 *
 * HTML ELEMENTI (svi su u index.blade.php):
 *   - [data-usermanager-users-list]  = glavni kontejner (card)
 *   - #kt_users_search_input         = polje za pretragu
 *   - #kt_users_table_tbody          = tbody tabele sa redovima
 *   - #kt_users_pagination           = omotač za paginaciju (labela + linkovi)
 *   - #kt_users_pagination_summary  = labela "Prikazano X – Y od Z rezultata"
 *   - #kt_users_pagination_links     = kontejner za linkove (Previous, brojevi, Next)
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
        paginationSummary: '#kt_users_pagination_summary',
        paginationLinks: '#kt_users_pagination_links',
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
        table: '#kt_table_users',
        sortTh: '[data-kt-users-sort]',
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
        if (params.sort) {
            delovi.push('sort=' + encodeURIComponent(params.sort));
        }
        if (params.sort_dir) {
            delovi.push('sort_dir=' + encodeURIComponent(params.sort_dir));
        }
        if (params.format) {
            delovi.push('format=' + encodeURIComponent(params.format));
        }
        if (params.page) {
            delovi.push('page=' + encodeURIComponent(String(params.page)));
        }

        return delovi.length > 0 ? '?' + delovi.join('&') : '';
    }

    /**
     * Zamenjuje sadržaj tabele (tbody), labele rezultata (Prikazano X–Y od Z) i linkova paginacije.
     * Ponovo pokreće Metronic menije na novim linkovima.
     *
     * KORIŠĆENJE: Koristi se i posle učitavanja liste (pretraga/filter) i posle klika na paginaciju.
     */
    function primeniOdgovor(podaci, elementi, callback) {
        elementi.tbody.innerHTML = podaci.rows || '';
        if (elementi.paginationSummary) {
            elementi.paginationSummary.textContent = podaci.pagination_summary || '';
        }
        if (elementi.paginationLinks) {
            elementi.paginationLinks.innerHTML = podaci.pagination || '';
        }

        if (typeof KTMenu !== 'undefined') {
            KTMenu.createInstances();
        }
        if (typeof callback === 'function') {
            callback(podaci);
        }
    }

    /**
     * Šalje AJAX zahtev serveru, prima JSON sa novim redovima i paginacijom,
     * i zamenjuje sadržaj tabele i paginacije bez reload-a stranice.
     *
     * KORIŠĆENJE: Poziva se na promenu pretrage, "Primeni" filter, "Reset",
     *             ili pri AJAX paginaciji (kada se prosledi pun URL).
     * @param {string} url - pun URL za zahtev (npr. searchUrl + napraviQueryString(params) ili link.href)
     * @param {Object} elementi - { tbody, pagination, spinner }
     * @param {Function} callback - opciono, poziva se nakon primene odgovora (npr. za badge filtera)
     */
    function ucitajKorisnike(url, elementi, callback) {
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
                primeniOdgovor(podaci, elementi, callback);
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

        var sort = kontejner.getAttribute('data-sort') || '';
        var sortDir = kontejner.getAttribute('data-sort-dir') || 'desc';

        return {
            q: (elementi.input.value || '').trim(),
            role: selectUloga && selectUloga.value ? selectUloga.value : '',
            status: selectStatus && selectStatus.value ? selectStatus.value : '',
            email_verification: selectEmailVerification && selectEmailVerification.value ? selectEmailVerification.value : '',
            created_from: inputCreatedFrom && inputCreatedFrom.value ? inputCreatedFrom.value : '',
            created_to: inputCreatedTo && inputCreatedTo.value ? inputCreatedTo.value : '',
            sort: sort,
            sort_dir: sortDir,
        };
    }

    /**
     * Ažurira ikone sortiranja u thead: prikaže strelicu (↑/↓) na aktivnoj koloni.
     */
    function azurirajSortIkone(kontejner) {
        var sort = kontejner.getAttribute('data-sort') || '';
        var sortDir = kontejner.getAttribute('data-sort-dir') || 'desc';
        var table = kontejner.querySelector(SELECTORS.table);
        if (!table) return;
        var headers = table.querySelectorAll(SELECTORS.sortTh);
        var arrow = sortDir === 'asc' ? ' \u2191' : ' \u2193';
        headers.forEach(function (th) {
            var iconSpan = th.querySelector('[data-sort-icon]');
            var col = th.getAttribute('data-sort');
            if (iconSpan) {
                if (col === sort) {
                    iconSpan.textContent = arrow;
                    iconSpan.classList.remove('d-none');
                } else {
                    iconSpan.textContent = '';
                    iconSpan.classList.add('d-none');
                }
            }
        });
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
            paginationSummary: document.getElementById('kt_users_pagination_summary'),
            paginationLinks: document.getElementById('kt_users_pagination_links'),
            spinner: document.getElementById('kt_users_search_spinner'),
        };

        if (!elementi.input || !elementi.tbody || !elementi.pagination) return;

        // Trenutno sortiranje: na učitavanju stranice koristi data-initial-sort / data-initial-sort-dir (iz URL)
        kontejner.setAttribute('data-sort', kontejner.getAttribute('data-initial-sort') || 'created_at');
        kontejner.setAttribute('data-sort-dir', kontejner.getAttribute('data-initial-sort-dir') || 'desc');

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
            var url = searchUrl + napraviQueryString(params || {});
            ucitajKorisnike(url, elementi, function () {
                azurirajFilterIndicator(kontejner, params);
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

        // 4c. Sortiranje tabele - klik na zaglavlje kolone
        var table = kontejner.querySelector(SELECTORS.table);
        if (table) {
            table.addEventListener('click', function (e) {
                var th = e.target.closest(SELECTORS.sortTh);
                if (!th) return;
                e.preventDefault();
                var col = th.getAttribute('data-sort');
                if (!col) return;
                var currentSort = kontejner.getAttribute('data-sort');
                var currentDir = kontejner.getAttribute('data-sort-dir') || 'desc';
                if (col === currentSort) {
                    currentDir = currentDir === 'asc' ? 'desc' : 'asc';
                } else {
                    currentDir = 'asc';
                }
                kontejner.setAttribute('data-sort', col);
                kontejner.setAttribute('data-sort-dir', currentDir);
                azurirajSortIkone(kontejner);
                izvrsiPretragu(true);
            });
        }

        // 5. AJAX paginacija - klik na link unutar bloka paginacije učitava stranicu preko AJAX-a
        // Delegacija na kontejneru jer se sadržaj #kt_users_pagination menja pri svakom odgovoru
        var basePath = searchUrl.indexOf('http') === 0
            ? new URL(searchUrl).pathname
            : (searchUrl.split('?')[0] || searchUrl);

        kontejner.addEventListener('click', function (e) {
            if (!elementi.pagination.contains(e.target)) return;
            var link = e.target.closest('a[href]');
            if (!link || !link.href || link.getAttribute('href') === '#') return;
            // Samo linkovi koji vode na listu korisnika (ista putanja)
            var linkPath = link.pathname || '';
            if (linkPath.indexOf(basePath) !== 0) return;

            e.preventDefault();

            if (elementi.spinner) {
                elementi.spinner.classList.remove('d-none');
            }

            fetch(link.href, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            })
                .then(function (odgovor) {
                    return odgovor.json();
                })
                .then(function (podaci) {
                    primeniOdgovor(podaci, elementi);
                    // Ažuriraj URL u browseru da odgovara trenutnoj stranici (osvežavanje ostaje na istoj strani)
                    if (window.history && window.history.pushState) {
                        window.history.pushState(null, '', link.href);
                    }
                })
                .catch(function () {
                    // Pri grešci ne prekidaj rad
                })
                .finally(function () {
                    if (elementi.spinner) {
                        elementi.spinner.classList.add('d-none');
                    }
                });
        });

        // 6. Export dropdown - Excel, CSV, PDF - otvara filtrirane rezultate u novom tabu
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

        // 6b. Bulk selection - checkbox select all, row checkboxes, bulk toolbar
        var bulkToolbar = kontejner.querySelector('[data-kt-user-table-toolbar="bulk"]');
        var baseToolbar = kontejner.querySelector('[data-kt-user-table-toolbar="base"]');
        var selectAllCheckbox = kontejner.querySelector('[data-kt-user-table-select="all"]');
        var bulkCountSpan = kontejner.querySelector('[data-usermanager-bulk-count]');
        var bulkDestroyUrl = kontejner.getAttribute('data-bulk-destroy-url');
        var bulkToggleUrl = kontejner.getAttribute('data-bulk-toggle-url');
        var bulkAssignUrl = kontejner.getAttribute('data-bulk-assign-url');
        var bulkResendUrl = kontejner.getAttribute('data-bulk-resend-url');
        var csrfToken = document.querySelector('meta[name="csrf-token"]') && document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        function azurirajBulkToolbar() {
            var checkboxes = kontejner.querySelectorAll('.js-user-checkbox:checked');
            var count = checkboxes.length;
            if (bulkCountSpan) bulkCountSpan.textContent = count + ' ' + (count === 1 ? 'selected' : 'selected');
            if (bulkToolbar && baseToolbar) {
                if (count > 0) {
                    bulkToolbar.classList.remove('d-none');
                    bulkToolbar.classList.add('d-flex');
                    baseToolbar.classList.add('d-none');
                } else {
                    bulkToolbar.classList.add('d-none');
                    bulkToolbar.classList.remove('d-flex');
                    baseToolbar.classList.remove('d-none');
                }
            }
            if (selectAllCheckbox) selectAllCheckbox.checked = count > 0 && count === kontejner.querySelectorAll('.js-user-checkbox').length;
        }

        function uzmiIzabraneIds() {
            var ids = [];
            kontejner.querySelectorAll('.js-user-checkbox:checked').forEach(function (cb) {
                ids.push(cb.value);
            });
            return ids;
        }

        kontejner.addEventListener('change', function (e) {
            if (e.target.matches('[data-kt-user-table-select="all"]')) {
                kontejner.querySelectorAll('.js-user-checkbox').forEach(function (cb) { cb.checked = e.target.checked; });
                azurirajBulkToolbar();
            } else if (e.target.matches('.js-user-checkbox')) {
                azurirajBulkToolbar();
            }
        });

        kontejner.addEventListener('click', function (e) {
            var bulkBtn = e.target.closest('.js-bulk-action');
            if (!bulkBtn) return;
            e.preventDefault();
            var action = bulkBtn.getAttribute('data-bulk-action');
            var ids = uzmiIzabraneIds();
            if (ids.length === 0) return;
            if (action === 'delete') {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Delete selected users?',
                        text: 'This cannot be undone.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Yes, delete'
                    }).then(function (r) {
                        if (r.isConfirmed && bulkDestroyUrl && csrfToken) {
                            var formData = new FormData();
                            formData.append('_token', csrfToken);
                            ids.forEach(function (id) { formData.append('ids[]', id); });
                            fetch(bulkDestroyUrl, { method: 'POST', body: formData, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                                .then(function () { window.location.reload(); });
                        }
                    });
                }
            } else if (action === 'disable' || action === 'enable') {
                if (bulkToggleUrl && csrfToken) {
                    var formData = new FormData();
                    formData.append('_token', csrfToken);
                    formData.append('enable', action === 'enable' ? '1' : '0');
                    ids.forEach(function (id) { formData.append('ids[]', id); });
                    fetch(bulkToggleUrl, { method: 'POST', body: formData, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                        .then(function () { window.location.reload(); });
                }
            } else if (action === 'resend') {
                if (bulkResendUrl && csrfToken) {
                    var formData = new FormData();
                    formData.append('_token', csrfToken);
                    ids.forEach(function (id) { formData.append('ids[]', id); });
                    fetch(bulkResendUrl, { method: 'POST', body: formData, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                        .then(function () { window.location.reload(); });
                }
            }
        });

        kontejner.addEventListener('click', function (e) {
            if (e.target.closest('.js-bulk-deselect')) {
                e.preventDefault();
                kontejner.querySelectorAll('.js-user-checkbox').forEach(function (cb) { cb.checked = false; });
                if (selectAllCheckbox) selectAllCheckbox.checked = false;
                azurirajBulkToolbar();
            }
        });

        kontejner.addEventListener('click', function (e) {
            var assignLink = e.target.closest('.js-bulk-assign-role');
            if (!assignLink) return;
            e.preventDefault();
            var role = assignLink.getAttribute('data-role');
            var ids = uzmiIzabraneIds();
            if (ids.length === 0 || !role || !bulkAssignUrl || !csrfToken) return;
            var formData = new FormData();
            formData.append('_token', csrfToken);
            formData.append('role', role);
            ids.forEach(function (id) { formData.append('ids[]', id); });
            fetch(bulkAssignUrl, { method: 'POST', body: formData, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function () { window.location.reload(); });
        });

        // Delegation for dynamically loaded rows - checkbox change
        elementi.tbody.addEventListener('change', function (e) {
            if (e.target.matches('.js-user-checkbox')) azurirajBulkToolbar();
        });

        // 7. SweetAlert potvrda za Disable/Enable i Delete (document - KT Menu dropdown je van kontejnera)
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

        // Prikaz broja aktivnih filtera i ikona sortiranja
        azurirajFilterIndicator(kontejner, uzmiParametreFiltera(kontejner, elementi));
        azurirajSortIkone(kontejner);
    }

    // Pokreni kada se stranica učita
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
