/**
 * Storefront category admin drawer – quick edit on category page.
 * Expects window.SfCategoryEditor from catalog::storefront.category-editor.init
 */
(function () {
    'use strict';

    const cfg = window.SfCategoryEditor;
    if (!cfg || !cfg.urls) {
        return;
    }

    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const i18n = cfg.i18n || {};
    let contentInited = false;
    let categorySlugLastAvailable = null;
    let slugCheckTimeout = null;
    let slugCheckAbort = null;
    function $(sel) {
        return document.querySelector(sel);
    }

    function toast(msg, isError) {
        let root = $('#sf-toast-root');
        if (!root) {
            root = document.createElement('div');
            root.id = 'sf-toast-root';
            root.className = 'sf-toast-root';
            document.body.appendChild(root);
        }
        root.innerHTML = '';
        const el = document.createElement('div');
        el.className = 'sf-toast ' + (isError ? 'sf-toast--error' : 'sf-toast--success');
        el.textContent = msg;
        root.appendChild(el);
        setTimeout(() => el.remove(), 3500);
    }

    function apiJson(url, method, body) {
        return fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: body ? JSON.stringify(body) : undefined,
        }).then((r) =>
            r.json().then((res) => {
                if (!r.ok || res.success === false) {
                    const slugErr = res.errors && res.errors.slug && res.errors.slug[0];
                    throw new Error(slugErr || res.message || i18n.error || 'Error');
                }
                return res;
            })
        );
    }

    function quickUpdate(data) {
        return apiJson(cfg.urls.quickUpdate, 'PATCH', data);
    }

    function normalizeSlugInput(value) {
        return (value || '').trim().replace(/^\/+/, '');
    }

    function isSlugChanged() {
        const original = normalizeSlugInput(cfg.originalSlug || '');
        const current = normalizeSlugInput($('#sf-cat-drawer-slug')?.value);
        return original !== '' && current !== '' && original !== current;
    }

    function clearSlugFeedback() {
        const slugInput = $('#sf-cat-drawer-slug');
        const feedbackEl = $('#sf-cat-drawer-slug-feedback');
        if (slugInput) {
            slugInput.classList.remove('sf-slug-input--ok', 'sf-slug-input--bad');
        }
        if (feedbackEl) {
            feedbackEl.hidden = true;
            feedbackEl.textContent = '';
            feedbackEl.className = 'sf-slug-feedback';
        }
        categorySlugLastAvailable = null;
    }

    function setSlugFeedback(available) {
        const slugInput = $('#sf-cat-drawer-slug');
        const feedbackEl = $('#sf-cat-drawer-slug-feedback');
        if (!slugInput || !feedbackEl) {
            return;
        }
        categorySlugLastAvailable = available;
        slugInput.classList.remove('sf-slug-input--ok', 'sf-slug-input--bad');
        feedbackEl.hidden = false;
        if (available) {
            slugInput.classList.add('sf-slug-input--ok');
            feedbackEl.textContent = i18n.slugAvailable || 'Slug is available.';
            feedbackEl.className = 'sf-slug-feedback sf-slug-feedback--ok';
        } else {
            slugInput.classList.add('sf-slug-input--bad');
            feedbackEl.textContent = i18n.slugTaken || 'Slug is taken.';
            feedbackEl.className = 'sf-slug-feedback sf-slug-feedback--bad';
        }
    }

    function checkDrawerSlug() {
        const slugInput = $('#sf-cat-drawer-slug');
        if (!slugInput || !cfg.urls.checkSlug) {
            return;
        }
        const slug = normalizeSlugInput(slugInput.value);
        if (!slug) {
            clearSlugFeedback();
            return;
        }
        if (!isSlugChanged()) {
            clearSlugFeedback();
            categorySlugLastAvailable = true;
            return;
        }
        if (slugCheckAbort) {
            slugCheckAbort.abort();
        }
        slugCheckAbort = new AbortController();
        let url = cfg.urls.checkSlug + '?slug=' + encodeURIComponent(slug);
        if (cfg.categoryId) {
            url += '&exclude_category_id=' + encodeURIComponent(cfg.categoryId);
        }
        if (cfg.storeId) {
            url += '&store_id=' + encodeURIComponent(cfg.storeId);
        }
        fetch(url, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            signal: slugCheckAbort.signal,
        })
            .then((r) => r.json())
            .then((data) => {
                slugCheckAbort = null;
                setSlugFeedback(!!data.available);
            })
            .catch((err) => {
                slugCheckAbort = null;
                if (err.name !== 'AbortError') {
                    clearSlugFeedback();
                }
            });
    }

    function debouncedSlugCheck() {
        if (slugCheckTimeout) {
            clearTimeout(slugCheckTimeout);
        }
        slugCheckTimeout = setTimeout(checkDrawerSlug, 400);
    }

    function initSlugCheck() {
        const slugInput = $('#sf-cat-drawer-slug');
        if (!slugInput || slugInput.dataset.slugCheckBound === '1') {
            return;
        }
        slugInput.dataset.slugCheckBound = '1';
        slugInput.addEventListener('input', debouncedSlugCheck);
    }

    function confirmSlugRedirect() {
        return new Promise((resolve) => {
            if (!isSlugChanged()) {
                resolve(true);
                return;
            }
            const originalSlug = normalizeSlugInput(cfg.originalSlug || '');
            const newSlug = normalizeSlugInput($('#sf-cat-drawer-slug')?.value);
            const escape = (s) => String(s || '').replace(/</g, '&lt;');
            const fromPath = escape(originalSlug);
            const toPath = escape(newSlug);
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    target: document.body,
                    heightAuto: false,
                    icon: 'question',
                    title: i18n.redirectConfirmTitle || 'Create 301 redirect?',
                    html:
                        '<p>' +
                        (i18n.redirectConfirmText ||
                            'URL will change. Create a 301 redirect from the old URL to the new one?') +
                        '</p><p class="mt-3"><strong>' +
                        (i18n.redirectFrom || 'From') +
                        ':</strong> /' +
                        fromPath +
                        '</p><p><strong>' +
                        (i18n.redirectTo || 'To') +
                        ':</strong> /' +
                        toPath +
                        '</p>',
                    showCancelButton: true,
                    confirmButtonText: i18n.redirectYes || 'Yes, create redirect',
                    cancelButtonText: i18n.redirectNo || 'No',
                }).then((result) => {
                    if (result.isConfirmed) {
                        resolve(true);
                    } else if (result.dismiss === Swal.DismissReason.cancel) {
                        resolve(false);
                    } else {
                        resolve(undefined);
                    }
                });
                return;
            }
            resolve(window.confirm((i18n.redirectConfirmText || 'Create 301 redirect?') + '\n/' + fromPath + ' → /' + toPath));
        });
    }

    function buildGeneralPayload(createRedirect) {
        const payload = {
            name: $('#sf-cat-drawer-name')?.value,
            slug: $('#sf-cat-drawer-slug')?.value,
            enabled: !!$('#sf-cat-drawer-enabled')?.checked,
            include_in_menu: !!$('#sf-cat-drawer-include-menu')?.checked,
        };
        if (isSlugChanged()) {
            payload.create_redirect = createRedirect ? 1 : 0;
        }
        return payload;
    }

    function handleGeneralSaveResponse(res, slugWasChanged) {
        let msg = i18n.categoryUpdated || i18n.saved || 'Saved';
        if (res.redirect_created && res.redirect_from && res.redirect_to) {
            const tpl = i18n.redirectCreated || 'Redirect created: /{from} → /{to}';
            msg += ' — ' + tpl.replace('{from}', res.redirect_from).replace('{to}', res.redirect_to);
        } else if (slugWasChanged) {
            msg += ' (' + (i18n.savedNoRedirect || 'no redirect') + ')';
        }
        toast(msg, false);
        const target = res.storefront_url || window.location.href;
        if (slugWasChanged && target && target !== window.location.href) {
            window.location.href = target;
        } else {
            location.reload();
        }
    }

    function setDrawerOpen(open, tabId) {
        const overlay = $('#sf-category-drawer-overlay');
        const drawer = $('#sf-category-drawer');
        if (!overlay || !drawer) {
            return;
        }
        overlay.dataset.open = open ? 'true' : 'false';
        drawer.classList.toggle('translate-x-full', !open);
        drawer.style.transform = open ? 'translateX(0)' : 'translateX(100%)';
        drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
        document.body.style.overflow = open ? 'hidden' : '';
        if (open) {
            showTab(tabId || 'general');
        }
    }

    function openDrawer(tabId) {
        setDrawerOpen(true, tabId);
    }

    function closeDrawer(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        setDrawerOpen(false);
    }

    function updateSeoCounts() {
        const title = ($('#sf-cat-drawer-meta-title')?.value || '').length;
        const desc = ($('#sf-cat-drawer-meta-description')?.value || '').length;
        const titleEl = $('#sf-cat-meta-title-count');
        const descEl = $('#sf-cat-meta-desc-count');
        if (titleEl) {
            titleEl.textContent = title + ' / 60';
        }
        if (descEl) {
            descEl.textContent = desc + ' / 160';
        }
    }

    function showTab(tabId) {
        document.querySelectorAll('#sf-category-drawer .sf-drawer-tab').forEach((t) => {
            t.dataset.active = t.dataset.tab === tabId ? 'true' : 'false';
        });
        document.querySelectorAll('#sf-category-drawer .sf-tab-pane').forEach((p) => {
            p.classList.toggle('hidden', p.id !== 'sf-tab-' + tabId);
        });
        if (tabId === 'seo') {
            updateSeoCounts();
        }
        if (tabId === 'content') {
            scheduleContentEditorsInit();
        }
    }

    function isContentTabVisible() {
        const tab = document.getElementById('sf-tab-content');
        return tab && !tab.classList.contains('hidden');
    }

    function scheduleContentEditorsInit() {
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                if (initDrawerEditors()) {
                    contentInited = true;
                }
            });
        });
    }

    const SUMMERNOTE_TOOLBAR = [
        ['style', ['style', 'bold', 'italic', 'underline', 'clear']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['insert', ['link']],
        ['view', ['codeview']],
    ];

    function initDrawerEditors() {
        const $jq = window.jQuery;
        if (!$jq || !$jq.fn || !$jq.fn.summernote) {
            return false;
        }
        if (!isContentTabVisible()) {
            return false;
        }

        const $above = $jq('#sf-cat-drawer-desc-above');
        const $below = $jq('#sf-cat-drawer-desc-below');
        if (!$above.length || !$below.length) {
            return false;
        }

        const aboveHtml = cfg.contentHtml?.description_above || cfg.content?.description_above || '';
        const belowHtml = cfg.contentHtml?.description_below || cfg.content?.description_below || '';
        const summernoteBase = { dialogsInBody: true, disableDragAndDrop: true, height: 220, toolbar: SUMMERNOTE_TOOLBAR };

        function bootEditor($el, initialHtml) {
            if ($el.data('summernote')) {
                return;
            }
            $el.summernote(summernoteBase);
            if (initialHtml) {
                $el.summernote('code', initialHtml);
            }
        }

        bootEditor($above, aboveHtml);
        bootEditor($below, belowHtml);
        return true;
    }

    function ensureContentEditorsReady() {
        if (!contentInited) {
            initDrawerEditors();
        }
    }

    function collectContentPayload() {
        const $jq = window.jQuery;
        let descriptionAbove = '';
        let descriptionBelow = '';
        if ($jq) {
            const $a = $jq('#sf-cat-drawer-desc-above');
            const $b = $jq('#sf-cat-drawer-desc-below');
            if ($a.data('summernote')) {
                descriptionAbove = $a.summernote('code');
            }
            if ($b.data('summernote')) {
                descriptionBelow = $b.summernote('code');
            }
        }
        return {
            h1_override: ($('#sf-cat-drawer-h1')?.value || '').trim() || null,
            featured_snippet_paragraph: ($('#sf-cat-drawer-snippet')?.value || '').trim() || null,
            description_above: descriptionAbove,
            description_below: descriptionBelow,
        };
    }

    function bindEvents() {
        $('#sf-cat-admin-drawer-btn')?.addEventListener('click', () => openDrawer('general'));
        const closeBtn = $('#sf-category-drawer-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', closeDrawer);
        }
        $('#sf-category-drawer-overlay')?.addEventListener('click', closeDrawer);
        $('#sf-cat-drawer-meta-title')?.addEventListener('input', updateSeoCounts);
        $('#sf-cat-drawer-meta-description')?.addEventListener('input', updateSeoCounts);
        document.querySelectorAll('#sf-category-drawer .sf-drawer-tab').forEach((t) => {
            t.addEventListener('click', () => showTab(t.dataset.tab));
        });

        $('#sf-cat-drawer-save-general')?.addEventListener('click', function () {
            const btn = this;
            const newSlug = normalizeSlugInput($('#sf-cat-drawer-slug')?.value);
            if (newSlug && isSlugChanged() && categorySlugLastAvailable === false) {
                toast(i18n.slugTaken || 'Slug is taken.', true);
                $('#sf-cat-drawer-slug')?.focus();
                return;
            }
            const slugWasChanged = isSlugChanged();
            btn.disabled = true;
            const runSave = (createRedirect) =>
                quickUpdate(buildGeneralPayload(createRedirect))
                    .then((res) => handleGeneralSaveResponse(res, slugWasChanged))
                    .catch((err) => toast(err.message || i18n.error, true))
                    .finally(() => {
                        btn.disabled = false;
                    });
            if (slugWasChanged) {
                confirmSlugRedirect().then((createRedirect) => {
                    if (createRedirect === undefined) {
                        btn.disabled = false;
                        return;
                    }
                    runSave(createRedirect);
                });
                return;
            }
            runSave(true);
        });

        $('#sf-cat-drawer-save-content')?.addEventListener('click', function () {
            this.disabled = true;
            ensureContentEditorsReady();
            quickUpdate(collectContentPayload())
                .then(() => {
                    toast(i18n.categoryUpdated || i18n.saved || 'Saved', false);
                    location.reload();
                })
                .catch((err) => toast(err.message || i18n.error, true))
                .finally(() => {
                    this.disabled = false;
                });
        });

        $('#sf-cat-drawer-save-seo')?.addEventListener('click', function () {
            this.disabled = true;
            quickUpdate({
                meta_title: $('#sf-cat-drawer-meta-title')?.value,
                meta_description: $('#sf-cat-drawer-meta-description')?.value,
                meta_robots: $('#sf-cat-drawer-meta-robots')?.value,
            })
                .then(() => toast(i18n.seoSaved || 'SEO saved', false))
                .catch((err) => toast(err.message || i18n.error, true))
                .finally(() => {
                    this.disabled = false;
                });
        });
    }

    function init() {
        initSlugCheck();
        updateSeoCounts();
        bindEvents();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
