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
        filterTrashed: '[data-kt-user-table-filter="trashed"]',
        filterEmailVerification: '[data-kt-user-table-filter="email-verification"]',
        filterCreatedFrom: '[data-kt-user-table-filter="created-from"]',
        filterCreatedTo: '[data-kt-user-table-filter="created-to"]',
        filterApply: '[data-kt-user-table-filter="filter"]',
        filterReset: '[data-kt-user-table-filter="reset"]',
        filterBadge: '[data-kt-user-table-filter="badge"]',
        filterLabel: '[data-kt-user-table-filter="label"]',
        table: '#kt_table_users',
        sortTh: '[data-kt-users-sort]',
        addUserForm: '#kt_modal_add_user_form',
        addUserModal: '#kt_modal_add_user',
        addUserEmailInput: '#kt_modal_add_user_form input[name="email"]',
    };

    /** Koliko milisekundi da sačeka od poslednjeg unosa pre slanja zahteva (pretraga) */
    var DEBOUNCE_DELAY = 300;

    /** Debounce za proveru email-a (blur) */
    var EMAIL_CHECK_DEBOUNCE = 400;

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
        if (params.trashed) {
            delovi.push('trashed=' + encodeURIComponent(params.trashed));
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
        var formFilter = kontejner.querySelector('[data-kt-user-table-filter="form"]') || document.querySelector('[data-kt-user-table-filter="form"]');
        if (!formFilter) return { q: (elementi.input?.value || '').trim(), role: '', status: '', trashed: '', email_verification: '', created_from: '', created_to: '', sort: kontejner.getAttribute('data-sort') || '', sort_dir: kontejner.getAttribute('data-sort-dir') || 'desc' };
        var selectUloga = formFilter.querySelector('[data-kt-user-table-filter="role"]');
        var selectStatus = formFilter.querySelector('[data-kt-user-table-filter="status"]');
        var selectTrashed = formFilter.querySelector('[data-kt-user-table-filter="trashed"]');
        var selectEmailVerification = formFilter.querySelector('[data-kt-user-table-filter="email-verification"]');
        var inputCreatedFrom = formFilter.querySelector('[data-kt-user-table-filter="created-from"]');
        var inputCreatedTo = formFilter.querySelector('[data-kt-user-table-filter="created-to"]');

        var sort = kontejner.getAttribute('data-sort') || '';
        var sortDir = kontejner.getAttribute('data-sort-dir') || 'desc';

        return {
            q: (elementi.input.value || '').trim(),
            role: selectUloga && selectUloga.value ? selectUloga.value : '',
            status: selectStatus && selectStatus.value ? selectStatus.value : '',
            trashed: selectTrashed && selectTrashed.value ? selectTrashed.value : '',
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
        if (params.trashed) count++;
        if (params.email_verification) count++;
        if (params.created_from) count++;
        if (params.created_to) count++;
        if (params.with_deleted) count++;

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
                var formFilter = kontejner.querySelector('[data-kt-user-table-filter="form"]') || document.querySelector('[data-kt-user-table-filter="form"]');
                if (!formFilter) return;
                var selectUloga = formFilter.querySelector('[data-kt-user-table-filter="role"]');
                var selectStatus = formFilter.querySelector('[data-kt-user-table-filter="status"]');
                var selectTrashed = formFilter.querySelector('[data-kt-user-table-filter="trashed"]');
                var selectEmailVerification = formFilter.querySelector('[data-kt-user-table-filter="email-verification"]');
                var inputCreatedFrom = formFilter.querySelector('[data-kt-user-table-filter="created-from"]');
                var inputCreatedTo = formFilter.querySelector('[data-kt-user-table-filter="created-to"]');
                if (selectUloga) selectUloga.value = '';
                if (selectStatus) selectStatus.value = '';
                if (selectTrashed) selectTrashed.value = '';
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

        // 6b. Add User modal - email provera na blur, AJAX submit
        var addUserForm = document.querySelector(SELECTORS.addUserForm);
        var storeUrl = kontejner.getAttribute('data-store-url');
        var checkEmailUrl = kontejner.getAttribute('data-check-email-url');
        var msgUserCreated = kontejner.getAttribute('data-msg-user-created') || 'Korisnik je kreiran.';
        var msgEmailTaken = kontejner.getAttribute('data-msg-email-taken') || 'Ovaj email je već zauzet.';

        if (addUserForm && storeUrl && checkEmailUrl) {
            var emailInput = addUserForm.querySelector('input[name="email"]');
            if (emailInput) {
                var emailCheckTimer;
                emailInput.addEventListener('blur', function () {
                    var email = (this.value || '').trim();
                    if (!email || email.length < 3) return;

                    clearTimeout(emailCheckTimer);
                    emailCheckTimer = setTimeout(function () {
                        fetch(checkEmailUrl + '?email=' + encodeURIComponent(email), {
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                        })
                            .then(function (r) { return r.json(); })
                            .then(function (data) {
                                if (!data.available && typeof Swal !== 'undefined') {
                                    Swal.fire({
                                        toast: true,
                                        position: 'top-end',
                                        icon: 'warning',
                                        title: msgEmailTaken,
                                        showConfirmButton: false,
                                        timer: 3500,
                                        timerProgressBar: true,
                                    });
                                }
                            })
                            .catch(function () {});
                    }, EMAIL_CHECK_DEBOUNCE);
                });
            }

            addUserForm.addEventListener('submit', function (e) {
                e.preventDefault();
                var submitBtn = addUserForm.querySelector('button[type="submit"]');
                var originalLabel = submitBtn ? submitBtn.querySelector('.indicator-label') : null;
                var originalText = originalLabel ? originalLabel.textContent : '';

                if (submitBtn) {
                    submitBtn.disabled = true;
                    if (originalLabel) originalLabel.textContent = '...';
                }

                var formData = new FormData(addUserForm);

                fetch(storeUrl, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': addUserForm.querySelector('input[name="_token"]')?.value || '',
                    },
                })
                    .then(function (response) {
                        return response.json().then(function (data) {
                            return { ok: response.ok, status: response.status, data: data };
                        });
                    })
                    .then(function (result) {
                        if (result.ok && result.data.success) {
                            var modalEl = document.querySelector(SELECTORS.addUserModal);
                            if (modalEl && typeof bootstrap !== 'undefined') {
                                var bsModal = bootstrap.Modal.getInstance(modalEl);
                                if (bsModal) bsModal.hide();
                            }
                            addUserForm.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
                            addUserForm.querySelectorAll('.invalid-feedback').forEach(function (el) { el.remove(); });
                            addUserForm.reset();
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    toast: true,
                                    position: 'top-end',
                                    icon: 'success',
                                    title: result.data.message || msgUserCreated,
                                    showConfirmButton: false,
                                    timer: 3000,
                                    timerProgressBar: true,
                                });
                            }
                            var url = searchUrl + napraviQueryString(uzmiParametreFiltera(kontejner, elementi));
                            ucitajKorisnike(url, elementi, function () {
                                azurirajFilterIndicator(kontejner, uzmiParametreFiltera(kontejner, elementi));
                            });
                        } else if (result.status === 422 && result.data.errors) {
                            var errors = result.data.errors;
                            addUserForm.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
                            addUserForm.querySelectorAll('.invalid-feedback').forEach(function (el) { el.remove(); });
                            Object.keys(errors).forEach(function (field) {
                                var input = addUserForm.querySelector('[name="' + field + '"]');
                                if (input) {
                                    input.classList.add('is-invalid');
                                    var msg = Array.isArray(errors[field]) ? errors[field][0] : errors[field];
                                    var div = document.createElement('div');
                                    div.className = 'invalid-feedback d-block';
                                    div.textContent = msg;
                                    input.parentNode.appendChild(div);
                                }
                            });
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    toast: true,
                                    position: 'top-end',
                                    icon: 'error',
                                    title: result.data.message || 'Molimo ispravite greške.',
                                    showConfirmButton: false,
                                    timer: 4000,
                                    timerProgressBar: true,
                                });
                            }
                        } else if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'error',
                                title: result.data.message || 'Došlo je do greške.',
                                showConfirmButton: false,
                                timer: 3000,
                                timerProgressBar: true,
                            });
                        }
                    })
                    .catch(function () {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'error',
                                title: 'Došlo je do greške.',
                                showConfirmButton: false,
                                timer: 3000,
                                timerProgressBar: true,
                            });
                        }
                    })
                    .finally(function () {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            if (originalLabel) originalLabel.textContent = originalText;
                        }
                    });
            });
        }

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
