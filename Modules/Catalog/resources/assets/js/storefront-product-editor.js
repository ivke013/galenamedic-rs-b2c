/**
 * Storefront product admin drawer – quick edit + AI description.
 * Expects window.SfProductEditor config from catalog::storefront.product-editor.init
 */
(function () {
    'use strict';

    const cfg = window.SfProductEditor;
    if (!cfg || !cfg.urls) {
        return;
    }
    if (!cfg.urls.quickUpdate && !cfg.urls.editorConfig) {
        return;
    }

    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let i18n = cfg.i18n || {};

    let sfSelectedCategoryIds = [...(cfg.categoryIds || [])];
    let sfSelectedRelated = [...(cfg.relatedProducts || [])];
    let sfCategoryTreeData = [];
    let contentInited = false;
    let brandSelect2Inited = false;
    let stockSelect2Inited = false;
    let generalInited = false;
    let relatedPickerInited = false;
    let activeProductId = cfg.productId || null;
    let pendingAiContent = null;
    let productSlugLastAvailable = null;
    let slugCheckTimeout = null;
    let slugCheckAbort = null;
    const AI_PROMPT_STORAGE_KEY = 'sf-ai-system-prompt';
    const AI_PROMPT_VERSION_KEY = 'sf-ai-prompt-version';
    const AI_PROMPT_CUSTOM = 'custom';

    function $(sel) {
        return document.querySelector(sel);
    }

    function productDrawer() {
        return document.getElementById('sf-product-drawer');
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
        }).then((r) => r.json().then((res) => {
            if (!r.ok || res.success === false) {
                const slugErr = res.errors && res.errors.slug && res.errors.slug[0];
                throw new Error(slugErr || res.message || i18n.error || 'Error');
            }
            return res;
        }));
    }

    function normalizeSlugInput(value) {
        let slug = (value || '').trim();
        if (slug.startsWith('product/')) {
            slug = slug.slice('product/'.length);
        }
        return slug;
    }

    function isSlugChanged() {
        const original = normalizeSlugInput(cfg.originalSlug || '');
        const current = normalizeSlugInput($('#sf-drawer-slug')?.value);
        return original !== '' && current !== '' && original !== current;
    }

    function clearSlugFeedback() {
        const slugInput = $('#sf-drawer-slug');
        const feedbackEl = $('#sf-drawer-slug-feedback');
        if (slugInput) {
            slugInput.classList.remove('sf-slug-input--ok', 'sf-slug-input--bad');
        }
        if (feedbackEl) {
            feedbackEl.hidden = true;
            feedbackEl.textContent = '';
            feedbackEl.className = 'sf-slug-feedback';
        }
        productSlugLastAvailable = null;
    }

    function setSlugFeedback(available) {
        const slugInput = $('#sf-drawer-slug');
        const feedbackEl = $('#sf-drawer-slug-feedback');
        if (!slugInput || !feedbackEl) {
            return;
        }
        productSlugLastAvailable = available;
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
        const slugInput = $('#sf-drawer-slug');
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
            productSlugLastAvailable = true;
            return;
        }
        if (slugCheckAbort) {
            slugCheckAbort.abort();
        }
        slugCheckAbort = new AbortController();
        let url = cfg.urls.checkSlug + '?slug=' + encodeURIComponent(slug);
        if (cfg.productId) {
            url += '&exclude_product_id=' + encodeURIComponent(cfg.productId);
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
        const slugInput = $('#sf-drawer-slug');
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
            const newSlug = normalizeSlugInput($('#sf-drawer-slug')?.value);
            const escape = (s) => String(s || '').replace(/</g, '&lt;');
            const fromPath = 'product/' + escape(originalSlug);
            const toPath = 'product/' + escape(newSlug);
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
            const msg =
                (i18n.redirectConfirmText || 'Create 301 redirect?') +
                '\n/' +
                fromPath +
                ' → /' +
                toPath;
            resolve(window.confirm(msg));
        });
    }

    function buildGeneralPayload(createRedirect) {
        const payload = {
            name: $('#sf-drawer-name')?.value,
            slug: $('#sf-drawer-slug')?.value,
            brand_id: $('#sf-drawer-brand')?.value || null,
            price: parseFloat($('#sf-drawer-price')?.value) || 0,
            special_price: $('#sf-drawer-special-price')?.value || null,
            stock_status: $('#sf-drawer-stock-status')?.value || 'in_stock',
        };
        if (isSlugChanged()) {
            payload.create_redirect = createRedirect ? 1 : 0;
        }
        const catEl = $('#sf-drawer-category-ids');
        if (catEl) {
            payload.category_ids = JSON.parse(catEl.value || '[]');
        }
        const countryEl = $('#sf-drawer-country');
        if (countryEl) {
            payload.country_of_manufacture = countryEl.value || null;
        }
        const relEl = $('#sf-drawer-related-ids');
        if (relEl) {
            payload.related_product_ids = JSON.parse(relEl.value || '[]');
        }
        return payload;
    }

    function handleGeneralSaveResponse(res, slugWasChanged) {
        let msg = i18n.saved || 'Saved';
        if (res.redirect_created && res.redirect_from && res.redirect_to) {
            const tpl = i18n.redirectCreated || 'Redirect created: /{from} → /{to}';
            msg += ' — ' + tpl.replace('{from}', res.redirect_from).replace('{to}', res.redirect_to);
        } else if (slugWasChanged) {
            msg += ' (' + (i18n.savedNoRedirect || 'no redirect') + ')';
        }
        toast(msg, false);
        if (cfg.mode === 'list') {
            closeDrawer();
            window.location.reload();
            return;
        }
        const target = res.storefront_url || window.location.href;
        if (slugWasChanged && target && target !== window.location.href) {
            window.location.href = target;
        } else {
            location.reload();
        }
    }

    function saveGeneralTab(createRedirect) {
        return quickUpdate(buildGeneralPayload(createRedirect));
    }

    function quickUpdate(data) {
        return apiJson(cfg.urls.quickUpdate, 'PATCH', data);
    }

    function setPrimaryImage(mediaId) {
        return apiJson(cfg.urls.setPrimaryImage, 'POST', { media_id: mediaId });
    }

    function stripNiceSelectFromDrawer() {
        const $jq = window.jQuery;
        if (!$jq) {
            return;
        }
        $jq('#sf-product-drawer select').each(function () {
            const $el = $jq(this);
            if ($jq.fn.niceSelect) {
                try {
                    $el.niceSelect('destroy');
                } catch (e) {
                    /* already destroyed */
                }
            }
            $el.next('.nice-select').remove();
            $el.css('display', '');
        });
    }

    function destroyDrawerEditors() {
        const $jq = window.jQuery;
        if (!$jq) {
            return;
        }
        ['#sf-drawer-short-desc', '#sf-drawer-desc'].forEach((sel) => {
            const $el = $jq(sel);
            if ($el.length && $el.data('summernote')) {
                try {
                    $el.summernote('destroy');
                } catch (e) {
                    /* */
                }
            }
        });
    }

    function destroyDrawerSelect2() {
        const $jq = window.jQuery;
        if (!$jq || !$jq.fn.select2) {
            return;
        }
        ['#sf-drawer-brand', '#sf-drawer-stock-status'].forEach((sel) => {
            const $el = $jq(sel);
            if ($el.length && $el.data('select2')) {
                try {
                    $el.select2('destroy');
                } catch (e) {
                    /* */
                }
            }
        });
    }

    function resetDrawerState() {
        destroyDrawerEditors();
        destroyDrawerSelect2();
        contentInited = false;
        generalInited = false;
        brandSelect2Inited = false;
        stockSelect2Inited = false;
        relatedPickerInited = false;
        productSlugLastAvailable = null;
    }

    function editorConfigUrl(productId) {
        const tpl = cfg.urls.editorConfig || '';
        return tpl.replace('__PRODUCT_ID__', String(productId));
    }

    function loadProductConfig(productId) {
        const url = editorConfigUrl(productId);
        return fetch(url, {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        }).then((r) => r.json().then((res) => {
            if (!r.ok || !res.success || !res.config) {
                throw new Error(res.message || i18n.error || 'Error');
            }
            return res.config;
        }));
    }

    function hydrateDrawerImages() {
        const grid = $('#sf-drawer-image-grid');
        if (!grid) {
            return;
        }
        const images = cfg.images || [];
        if (!images.length) {
            grid.innerHTML = '';
            return;
        }
        grid.innerHTML = images
            .map(
                (img) =>
                    '<div class="sf-image-thumb"><img src="' +
                    String(img.thumb || img.url || '').replace(/"/g, '&quot;') +
                    '" alt=""></div>'
            )
            .join('');
    }

    function hydrateDrawerCategoriesDisplay() {
        const display = $('#sf-drawer-category-display');
        const input = $('#sf-drawer-category-input');
        const hidden = $('#sf-drawer-category-ids');
        if (hidden) {
            hidden.value = JSON.stringify(sfSelectedCategoryIds);
        }
        const names = (cfg.categoriesList || [])
            .map((c) => c.name)
            .filter(Boolean)
            .join(', ');
        if (input) {
            input.value = names || '';
            input.placeholder = i18n.selectCategories || 'Select categories';
        }
        if (display) {
            display.textContent = names || '—';
        }
    }

    function hydrateDrawer(data) {
        const shellUrls = Object.assign({}, cfg.urls || {});
        Object.assign(cfg, data);
        cfg.urls = Object.assign({}, shellUrls, data?.urls || {});
        if (data.i18n) {
            cfg.i18n = data.i18n;
            i18n = cfg.i18n;
        }
        activeProductId = cfg.productId || null;
        sfSelectedCategoryIds = [...(cfg.categoryIds || [])];
        sfSelectedRelated = [...(cfg.relatedProducts || [])];
        cfg.originalSlug = cfg.originalSlug || (cfg.general?.slug || '');

        const g = cfg.general || {};
        const nameEl = $('#sf-drawer-name');
        const slugEl = $('#sf-drawer-slug');
        const priceEl = $('#sf-drawer-price');
        const specialEl = $('#sf-drawer-special-price');
        const brandEl = $('#sf-drawer-brand');
        const stockEl = $('#sf-drawer-stock-status');
        const countryHidden = $('#sf-drawer-country');
        const countryInput = $('#sf-drawer-country-input');
        const metaTitle = $('#sf-drawer-meta-title');
        const metaDesc = $('#sf-drawer-meta-description');
        const adminLink = $('#sf-drawer-admin-link');

        if (nameEl) {
            nameEl.value = g.name || '';
        }
        if (slugEl) {
            slugEl.value = g.slug || '';
        }
        if (priceEl) {
            priceEl.value = g.price ?? '';
        }
        if (specialEl) {
            specialEl.value = g.special_price ?? '';
        }
        if (brandEl) {
            brandEl.value = g.brand_id ? String(g.brand_id) : '';
        }
        if (stockEl) {
            stockEl.value = g.stock_status || 'in_stock';
        }
        if (countryHidden) {
            countryHidden.value = g.country_of_manufacture || '';
        }
        if (countryInput && cfg.countries) {
            const code = g.country_of_manufacture || '';
            const match = (cfg.countries || []).find((c) => c.code === code);
            countryInput.value = match ? match.name : (code ? code : '');
        }
        document.querySelectorAll('#sf-drawer-country-list .sf-country-item').forEach((el) => {
            el.classList.toggle('is-selected', (el.dataset.code || '') === (g.country_of_manufacture || ''));
        });
        if (metaTitle) {
            metaTitle.value = cfg.seo?.meta_title || '';
        }
        if (metaDesc) {
            metaDesc.value = cfg.seo?.meta_description || '';
        }
        if (adminLink && cfg.urls?.adminEdit) {
            adminLink.href = cfg.urls.adminEdit;
        }
        const relHidden = $('#sf-drawer-related-ids');
        if (relHidden) {
            relHidden.value = JSON.stringify(sfSelectedRelated.map((x) => x.id));
        }

        hydrateDrawerImages();
        hydrateDrawerCategoriesDisplay();
        renderRelatedListUi();
        updateSeoCounts();
    }

    function openProductEditor(productId, triggerBtn) {
        if (!cfg.urls.editorConfig) {
            return;
        }
        if (triggerBtn) {
            triggerBtn.disabled = true;
        }
        loadProductConfig(productId)
            .then((data) => {
                resetDrawerState();
                hydrateDrawer(data);
                openDrawer();
            })
            .catch((err) => {
                toast(err.message || i18n.error || 'Error', true);
            })
            .finally(() => {
                if (triggerBtn) {
                    triggerBtn.disabled = false;
                }
            });
    }

    function openDrawer() {
        const overlay = $('#sf-product-drawer-overlay');
        const drawer = $('#sf-product-drawer');
        if (!overlay || !drawer) {
            return;
        }
        stripNiceSelectFromDrawer();
        overlay.dataset.open = 'true';
        drawer.style.transform = 'translateX(0)';
        drawer.classList.remove('translate-x-full');
        drawer.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        showTab('general');
    }

    function closeDrawer() {
        const overlay = $('#sf-product-drawer-overlay');
        const drawer = $('#sf-product-drawer');
        if (!overlay || !drawer) {
            return;
        }
        overlay.dataset.open = 'false';
        drawer.style.transform = '';
        drawer.classList.add('translate-x-full');
        drawer.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    function updateSeoCounts() {
        const title = ($('#sf-drawer-meta-title')?.value || '').length;
        const desc = ($('#sf-drawer-meta-description')?.value || '').length;
        const titleEl = $('#sf-meta-title-count');
        const descEl = $('#sf-meta-desc-count');
        if (titleEl) {
            titleEl.textContent = title + ' / 60';
            titleEl.className =
                'text-xs font-mono tabular-nums ' +
                (title <= 60 ? 'text-green-600' : title <= 70 ? 'text-amber-600' : 'text-red-600');
        }
        if (descEl) {
            descEl.textContent = desc + ' / 160';
            descEl.className =
                'text-xs font-mono tabular-nums ' +
                (desc <= 160 ? 'text-green-600' : desc <= 320 ? 'text-amber-600' : 'text-red-600');
        }
    }

    function showTab(tabId) {
        const drawer = productDrawer();
        if (!drawer) {
            return;
        }
        drawer.querySelectorAll('.sf-drawer-tab').forEach((t) => {
            t.dataset.active = t.dataset.tab === tabId ? 'true' : 'false';
        });
        drawer.querySelectorAll('.sf-tab-pane').forEach((p) => {
            p.classList.toggle('hidden', p.id !== 'sf-tab-' + tabId);
        });
        if (tabId === 'seo') {
            updateSeoCounts();
        }
        if (tabId === 'content') {
            scheduleContentEditorsInit();
        }
        if (tabId === 'image-seo') {
            loadImageSeoAudit();
        }
        if (tabId === 'general') {
            if (!brandSelect2Inited) {
                brandSelect2Inited = true;
                initBrandSelect2();
            }
            if (!stockSelect2Inited) {
                stockSelect2Inited = true;
                initStockSelect2();
            }
            if (!generalInited && cfg.urls.categoriesTree) {
                generalInited = true;
                initDrawerCategories();
                initDrawerCountry();
                initDrawerRelated();
            }
        }
    }

    function toRelativeMediaUrl(url) {
        if (!url || typeof url !== 'string') {
            return url;
        }
        try {
            const parsed = new URL(url, window.location.origin);
            const idx = parsed.pathname.indexOf('/storage/');
            if (idx !== -1) {
                return parsed.pathname.slice(idx);
            }
        } catch (e) {
            /* fall through */
        }
        const match = url.match(/\/storage\/[^\s"'?#]*/);
        return match ? match[0] : url;
    }

    function uploadImgToEditor(targetId) {
        return function (files) {
            const fd = new FormData();
            fd.append('file', files[0]);
            fd.append('_token', token);
            fd.append('collection', 'gallery');
            fetch(cfg.urls.mediaUpload, {
                method: 'POST',
                body: fd,
                headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                credentials: 'same-origin',
            })
                .then((r) => r.json())
                .then((res) => {
                    if (res.success && res.media && window.jQuery) {
                        const imgUrl = toRelativeMediaUrl(res.media.relative_url || res.media.url);
                        if (imgUrl) {
                            window.jQuery(targetId).summernote('insertImage', imgUrl);
                        }
                    }
                });
        };
    }

    const SUMMERNOTE_TOOLBAR_FULL = [
        ['style', ['style', 'bold', 'italic', 'underline', 'clear']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['insert', ['link', 'picture']],
        ['view', ['codeview']],
    ];
    const SUMMERNOTE_TOOLBAR_SHORT = [
        ['style', ['bold', 'italic', 'underline', 'clear']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['insert', ['link', 'picture']],
        ['view', ['codeview']],
    ];
    const SUMMERNOTE_TOOLBAR_BLOCK = [
        ['style', ['style', 'bold', 'italic', 'underline', 'clear']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['insert', ['link']],
        ['view', ['codeview']],
    ];

    function isContentTabVisible() {
        const tab = productDrawer()?.querySelector('#sf-tab-content');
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

    function applyProseToSummernote($el) {
        if (!$el || !$el.length) {
            return;
        }
        $el.next('.note-editor').find('.note-editable').addClass('prose-product prose-product--rich');
    }

    function initDrawerEditors() {
        const $jq = window.jQuery;
        if (!$jq || !$jq.fn || !$jq.fn.summernote) {
            return false;
        }
        if (!isContentTabVisible()) {
            return false;
        }

        const $short = $jq('#sf-drawer-short-desc');
        const $desc = $jq('#sf-drawer-desc');
        if (!$short.length || !$desc.length) {
            return false;
        }

        const shortHtml = cfg.content?.short_description || '';
        const descHtml = cfg.content?.description || '';
        const summernoteBase = {
            dialogsInBody: true,
            disableDragAndDrop: true,
        };

        function bootEditor($el, options, initialHtml) {
            if ($el.data('summernote')) {
                applyProseToSummernote($el);
                return;
            }
            $el.summernote(options);
            applyProseToSummernote($el);
            if (initialHtml) {
                $el.summernote('code', initialHtml);
            }
        }

        bootEditor(
            $short,
            {
                ...summernoteBase,
                height: 200,
                toolbar: SUMMERNOTE_TOOLBAR_SHORT,
                callbacks: { onImageUpload: uploadImgToEditor('#sf-drawer-short-desc') },
            },
            shortHtml
        );
        bootEditor(
            $desc,
            {
                ...summernoteBase,
                height: 320,
                toolbar: SUMMERNOTE_TOOLBAR_FULL,
                callbacks: { onImageUpload: uploadImgToEditor('#sf-drawer-desc') },
            },
            descHtml
        );

        return !!( $short.data('summernote') && $desc.data('summernote') );
    }

    function initDrawerSelect2(selector, placeholder) {
        const el = $(selector);
        if (!el || typeof window.jQuery === 'undefined' || !window.jQuery.fn.select2) {
            return;
        }
        const $el = window.jQuery(el);
        if (window.jQuery.fn.niceSelect) {
            try {
                $el.niceSelect('destroy');
            } catch (e) {
                /* */
            }
        }
        $el.next('.nice-select').remove();
        $el.css('display', '');
        if ($el.data('select2')) {
            return;
        }
        const drawer = window.jQuery('#sf-product-drawer');
        $el.select2({
            placeholder: placeholder || '',
            allowClear: !!placeholder,
            width: '100%',
            dropdownParent: drawer.length ? drawer : window.jQuery(document.body),
        });
    }

    function initBrandSelect2() {
        initDrawerSelect2('#sf-drawer-brand', i18n.selectBrand || 'Select brand');
    }

    function initStockSelect2() {
        initDrawerSelect2('#sf-drawer-stock-status', null);
    }

    function initSfPicker(opts) {
        const trigger = $(opts.trigger);
        const dropdown = $(opts.dropdown);
        const search = opts.search ? $(opts.search) : null;
        const done = opts.done ? $(opts.done) : null;
        if (!trigger || !dropdown) {
            return { open: () => {}, close: () => {} };
        }

        function open() {
            dropdown.classList.remove('sf-pe-hidden');
            dropdown.classList.add('is-open');
            search?.focus();
        }

        function close() {
            dropdown.classList.add('sf-pe-hidden');
            dropdown.classList.remove('is-open');
        }

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            if (dropdown.classList.contains('is-open')) {
                close();
            } else {
                open();
            }
        });
        done?.addEventListener('click', (e) => {
            e.preventDefault();
            close();
        });
        document.addEventListener('click', (e) => {
            if (
                dropdown.classList.contains('is-open') &&
                !trigger.contains(e.target) &&
                !dropdown.contains(e.target)
            ) {
                close();
            }
        });

        return { open, close };
    }

    function getCategoryNamesFromTree(categories, selectedIds) {
        const names = [];
        const idSet = new Set((selectedIds || []).map((id) => parseInt(id, 10)));

        function walk(cats) {
            (cats || []).forEach((c) => {
                if (idSet.has(parseInt(c.id, 10))) {
                    names.push(c.text);
                }
                if (c.children) {
                    walk(c.children);
                }
            });
        }

        walk(categories);
        return names;
    }

    function syncGlobalCategorySelection(ids) {
        sfSelectedCategoryIds = [...ids];
        const hidden = $('#sf-drawer-category-ids');
        if (hidden) {
            hidden.value = JSON.stringify(sfSelectedCategoryIds);
        }
        const input = $('#sf-drawer-category-input');
        if (input && sfCategoryTreeData.length) {
            input.value = sfSelectedCategoryIds.length
                ? getCategoryNamesFromTree(sfCategoryTreeData, sfSelectedCategoryIds).join(', ')
                : '';
        }
    }

    function mountCategoryTreePicker(opts) {
        const { treeEl, searchEl, idPrefix, getSelectedIds, setSelectedIds } = opts;
        if (!treeEl) {
            return { render: () => {}, filter: () => {} };
        }

        function toggleCategorySelection(categoryId, isChecked) {
            let ids = [...getSelectedIds()];
            if (isChecked) {
                if (ids.indexOf(categoryId) < 0) {
                    ids.push(categoryId);
                }
            } else {
                ids = ids.filter((x) => x !== categoryId);
            }
            setSelectedIds(ids);
            renderCatTree(sfCategoryTreeData);
        }

        function renderCatTree(categories, level, container) {
            level = level || 0;
            const target = container || treeEl;
            if (!target) {
                return;
            }
            if (level === 0 && !container) {
                target.innerHTML = '';
            }
            const selected = getSelectedIds();
            (categories || []).forEach((category) => {
                const catId = parseInt(category.id, 10);
                const hasChildren = category.children && category.children.length > 0;
                const isChecked = selected.indexOf(catId) >= 0;
                const row = document.createElement('div');
                row.id = 'sf-cat-item-' + idPrefix + category.id;
                row.className = 'sf-cat-item';
                row.style.paddingLeft = level * 16 + 'px';
                row.dataset.catId = category.id;
                row.dataset.catName = category.text || '';
                const chevron = hasChildren
                    ? '<span class="sf-cat-chevron" data-action="toggle" aria-hidden="true">▼</span>'
                    : '<span class="sf-cat-chevron sf-cat-chevron--spacer" aria-hidden="true"></span>';
                row.innerHTML =
                    chevron +
                    '<input type="checkbox" class="sf-cat-cb" value="' +
                    category.id +
                    '" ' +
                    (isChecked ? 'checked' : '') +
                    '>' +
                    '<span class="sf-cat-name">' +
                    (category.text || '').replace(/</g, '&lt;') +
                    '</span>';
                target.appendChild(row);

                const cb = row.querySelector('.sf-cat-cb');
                cb.addEventListener('change', function () {
                    toggleCategorySelection(parseInt(this.value, 10), this.checked);
                });
                row.addEventListener('click', (e) => {
                    if (e.target.closest('[data-action="toggle"]')) {
                        return;
                    }
                    if (e.target.type !== 'checkbox') {
                        cb.checked = !cb.checked;
                        toggleCategorySelection(parseInt(cb.value, 10), cb.checked);
                    }
                });

                const chevronEl = row.querySelector('[data-action="toggle"]');
                if (hasChildren) {
                    const childrenDiv = document.createElement('div');
                    childrenDiv.className = 'sf-cat-children sf-pe-hidden';
                    childrenDiv.id = 'sf-cat-children-' + idPrefix + category.id;
                    childrenDiv.dataset.parentId = category.id;
                    target.appendChild(childrenDiv);
                    renderCatTree(category.children, level + 1, childrenDiv);
                    chevronEl?.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const children = document.getElementById('sf-cat-children-' + idPrefix + category.id);
                        if (!children) {
                            return;
                        }
                        const expanded = !children.classList.contains('sf-pe-hidden');
                        children.classList.toggle('sf-pe-hidden', expanded);
                        chevronEl.textContent = expanded ? '▼' : '▲';
                    });
                }
            });
        }

        function filterCategories(searchTerm) {
            const q = (searchTerm || '').toLowerCase();
            treeEl.querySelectorAll('.sf-cat-item').forEach((item) => {
                const name = (item.dataset.catName || '').toLowerCase();
                const match = !q || name.indexOf(q) >= 0;
                item.style.display = match ? 'flex' : 'none';
                if (match) {
                    let parent = item.parentElement;
                    while (parent && parent !== treeEl) {
                        if (parent.classList && parent.classList.contains('sf-cat-children')) {
                            const parentId = parent.dataset.parentId;
                            const parentRow = document.getElementById('sf-cat-item-' + idPrefix + parentId);
                            if (parentRow) {
                                parentRow.style.display = 'flex';
                                const chevron = parentRow.querySelector('[data-action="toggle"]');
                                if (chevron) {
                                    chevron.textContent = '▲';
                                }
                            }
                            parent.classList.remove('sf-pe-hidden');
                        }
                        parent = parent.parentElement;
                    }
                }
            });
        }

        if (searchEl) {
            searchEl.addEventListener('input', function () {
                filterCategories(this.value);
            });
        }

        return {
            render: (categories) => renderCatTree(categories || sfCategoryTreeData),
            filter: filterCategories,
        };
    }

    function initDrawerCategories() {
        const treeUrl = cfg.urls.categoriesTree;
        const input = $('#sf-drawer-category-input');
        const treeEl = $('#sf-drawer-category-tree');
        const searchEl = $('#sf-drawer-category-search');
        const hidden = $('#sf-drawer-category-ids');
        if (!treeUrl || !treeEl) {
            return;
        }

        const picker = mountCategoryTreePicker({
            treeEl,
            searchEl,
            idPrefix: 'drawer-',
            getSelectedIds: () => sfSelectedCategoryIds,
            setSelectedIds: (ids) => {
                syncGlobalCategorySelection(ids);
            },
        });

        fetch(treeUrl)
            .then((r) => r.json())
            .then((data) => {
                sfCategoryTreeData = data;
                picker.render(data);
                if (input) {
                    input.value = sfSelectedCategoryIds.length
                        ? getCategoryNamesFromTree(data, sfSelectedCategoryIds).join(', ')
                        : '';
                }
            })
            .catch(() => {
                treeEl.innerHTML = '<p class="sf-cat-load-error">' + (i18n.loadFailed || 'Load failed') + '</p>';
            });

        initSfPicker({
            trigger: '#sf-drawer-category-input',
            dropdown: '#sf-drawer-category-dropdown',
            search: '#sf-drawer-category-search',
            done: '#sf-drawer-category-done',
        });
    }

    let inlineCategoryDraftIds = [];
    let inlineCategoryPicker = null;
    let inlineCategoryTreeLoaded = false;

    function buildInlineCategoriesDisplayHtml(selectedIds) {
        const idSet = new Set((selectedIds || []).map((id) => parseInt(id, 10)));
        const metaById = {};
        (cfg.categoriesList || []).forEach((c) => {
            metaById[parseInt(c.id, 10)] = c;
        });

        function metaFromTree(cats) {
            (cats || []).forEach((c) => {
                const id = parseInt(c.id, 10);
                if (!metaById[id]) {
                    metaById[id] = { id, name: c.text, url: null };
                }
                if (c.children) {
                    metaFromTree(c.children);
                }
            });
        }
        metaFromTree(sfCategoryTreeData);

        const items = (selectedIds || [])
            .map((id) => metaById[parseInt(id, 10)])
            .filter(Boolean);

        if (!items.length) {
            return '<span class="sf-inline-categories-empty">' + (i18n.selectCategories || 'Select categories…') + '</span>';
        }

        return items
            .map((item, index) => {
                const sep = index < items.length - 1 ? '<span class="sf-inline-category-sep">, </span>' : '';
                const name = String(item.name || '').replace(/</g, '&lt;');
                if (item.url) {
                    return (
                        '<a href="' +
                        item.url +
                        '" class="sf-inline-category-link" data-category-id="' +
                        item.id +
                        '">' +
                        name +
                        '</a>' +
                        sep
                    );
                }
                return (
                    '<span class="sf-inline-category-label" data-category-id="' +
                    item.id +
                    '">' +
                    name +
                    '</span>' +
                    sep
                );
            })
            .join('');
    }

    function refreshInlineCategoriesDisplay(selectedIds) {
        const display = $('#sf-inline-categories-display');
        if (!display) {
            return;
        }
        display.innerHTML = buildInlineCategoriesDisplayHtml(selectedIds);
        cfg.categoriesList = (selectedIds || [])
            .map((id) => {
                const parsed = parseInt(id, 10);
                const fromCfg = (cfg.categoriesList || []).find((c) => parseInt(c.id, 10) === parsed);
                if (fromCfg) {
                    return fromCfg;
                }
                const name = getCategoryNamesFromTree(sfCategoryTreeData, [parsed])[0] || '';
                return { id: parsed, name, url: null };
            })
            .filter((c) => c.name);
    }

    function ensureInlineCategoryPopover() {
        let pop = $('#sf-inline-category-popover');
        if (pop) {
            return pop;
        }
        pop = document.createElement('div');
        pop.id = 'sf-inline-category-popover';
        pop.className = 'sf-inline-category-popover hidden';
        pop.innerHTML =
            '<div class="sf-inline-category-popover-card">' +
            '<button type="button" class="sf-inline-category-popover-close" id="sf-inline-category-popover-close" aria-label="Close">&times;</button>' +
            '<h4 class="sf-inline-category-popover-title">' +
            (i18n.selectCategories || 'Categories') +
            '</h4>' +
            '<div class="sf-picker-dropdown-search">' +
            '<input type="text" id="sf-inline-category-search" placeholder="' +
            (i18n.searchCategories || 'Search categories…').replace(/"/g, '&quot;') +
            '">' +
            '</div>' +
            '<div id="sf-inline-category-tree" class="sf-picker-dropdown-body sf-inline-category-tree"></div>' +
            '<div class="sf-inline-category-popover-actions">' +
            '<button type="button" id="sf-inline-category-cancel" class="sf-drawer-btn-outline">' +
            (i18n.contentBlockCancel || 'Cancel') +
            '</button>' +
            '<button type="button" id="sf-inline-category-save" class="sf-drawer-btn-primary">' +
            (i18n.contentBlockSave || 'Save') +
            '</button></div></div>';
        document.body.appendChild(pop);

        const treeEl = pop.querySelector('#sf-inline-category-tree');
        const searchEl = pop.querySelector('#sf-inline-category-search');
        inlineCategoryPicker = mountCategoryTreePicker({
            treeEl,
            searchEl,
            idPrefix: 'inline-',
            getSelectedIds: () => inlineCategoryDraftIds,
            setSelectedIds: (ids) => {
                inlineCategoryDraftIds = [...ids];
            },
        });

        $('#sf-inline-category-popover-close')?.addEventListener('click', closeInlineCategoryPopover);
        $('#sf-inline-category-cancel')?.addEventListener('click', closeInlineCategoryPopover);
        $('#sf-inline-category-save')?.addEventListener('click', saveInlineCategorySelection);
        pop.addEventListener('click', (e) => {
            if (e.target === pop) {
                closeInlineCategoryPopover();
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && pop && !pop.classList.contains('hidden')) {
                closeInlineCategoryPopover();
            }
        });

        return pop;
    }

    function closeInlineCategoryPopover() {
        const pop = $('#sf-inline-category-popover');
        if (pop) {
            pop.classList.add('hidden');
        }
        const search = $('#sf-inline-category-search');
        if (search) {
            search.value = '';
        }
    }

    function positionInlineCategoryPopover(anchor) {
        const pop = ensureInlineCategoryPopover();
        const rect = anchor.getBoundingClientRect();
        const width = Math.min(360, window.innerWidth - 24);
        pop.style.width = width + 'px';
        pop.style.left = Math.max(12, Math.min(window.innerWidth - width - 12, rect.left)) + 'px';
        const top = Math.min(window.innerHeight - 80, rect.bottom + 8);
        pop.style.top = Math.max(12, top) + 'px';
    }

    function loadInlineCategoryTreeIfNeeded() {
        const treeEl = $('#sf-inline-category-tree');
        if (!cfg.urls.categoriesTree || !treeEl) {
            return Promise.resolve();
        }
        if (inlineCategoryTreeLoaded && sfCategoryTreeData.length) {
            inlineCategoryPicker?.render(sfCategoryTreeData);
            return Promise.resolve();
        }
        treeEl.innerHTML =
            '<p class="sf-cat-load-error">' + (i18n.loading || i18n.loadFailed || 'Loading…') + '</p>';
        return fetch(cfg.urls.categoriesTree, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then((r) => r.json())
            .then((data) => {
                sfCategoryTreeData = data;
                inlineCategoryTreeLoaded = true;
                inlineCategoryPicker?.render(data);
            })
            .catch(() => {
                treeEl.innerHTML = '<p class="sf-cat-load-error">' + (i18n.loadFailed || 'Load failed') + '</p>';
            });
    }

    function openInlineCategoryPopover(anchor) {
        inlineCategoryDraftIds = [...sfSelectedCategoryIds];
        const pop = ensureInlineCategoryPopover();
        positionInlineCategoryPopover(anchor);
        pop.classList.remove('hidden');
        loadInlineCategoryTreeIfNeeded().then(() => {
            inlineCategoryPicker?.filter('');
            $('#sf-inline-category-search')?.focus();
        });
    }

    function saveInlineCategorySelection() {
        if (!inlineCategoryDraftIds.length) {
            toast(i18n.categoryRequired || 'At least one category is required.', true);
            return;
        }
        const saveBtn = $('#sf-inline-category-save');
        if (saveBtn) {
            saveBtn.disabled = true;
        }
        quickUpdate({ category_ids: inlineCategoryDraftIds })
            .then(() => {
                syncGlobalCategorySelection(inlineCategoryDraftIds);
                refreshInlineCategoriesDisplay(inlineCategoryDraftIds);
                toast(i18n.productCategoriesSaved || i18n.saved || 'Saved', false);
                closeInlineCategoryPopover();
            })
            .catch((err) => toast(err.message || i18n.error, true))
            .finally(() => {
                if (saveBtn) {
                    saveBtn.disabled = false;
                }
            });
    }

    function initInlineProductCategories() {
        const display = $('#sf-inline-categories-display');
        if (!display || !cfg.urls.categoriesTree) {
            return;
        }
        display.classList.add('sf-editable-scalar');
        document.body.addEventListener(
            'dblclick',
            (e) => {
                const el = e.target.closest('[data-sf-inline-categories]');
                if (!el || el.closest('#sf-product-drawer') || el.closest('.note-editor')) {
                    return;
                }
                e.preventDefault();
                e.stopPropagation();
                if (sfBlockEditState) {
                    cancelBlockEdit();
                }
                closeScalarEditPopover();
                openInlineCategoryPopover(el);
            },
            true
        );
    }

    function initDrawerCountry() {
        const input = $('#sf-drawer-country-input');
        const dropdown = $('#sf-drawer-country-dropdown');
        const searchEl = $('#sf-drawer-country-search');
        const items = document.querySelectorAll('.sf-country-item');
        const picker = initSfPicker({
            trigger: '#sf-drawer-country-input',
            dropdown: '#sf-drawer-country-dropdown',
            search: '#sf-drawer-country-search',
            done: '#sf-drawer-country-done',
        });
        items.forEach((el) => {
            el.addEventListener('click', () => {
                const code = el.dataset.code || '';
                const hidden = $('#sf-drawer-country');
                if (hidden) {
                    hidden.value = code;
                }
                if (input) {
                    input.value = code ? el.textContent.trim() : '';
                }
                items.forEach((i) => i.classList.remove('is-selected'));
                el.classList.add('is-selected');
                picker.close();
            });
        });
        searchEl?.addEventListener('input', function () {
            const q = (this.value || '').toLowerCase();
            items.forEach((el) => {
                el.style.display = !q || (el.textContent || '').toLowerCase().indexOf(q) >= 0 ? 'block' : 'none';
            });
        });
    }

    function renderRelatedListUi() {
        const listEl = $('#sf-drawer-related-list');
        const hiddenEl = $('#sf-drawer-related-ids');
        if (!listEl) {
            return;
        }
        listEl.innerHTML = sfSelectedRelated
            .map(
                (p) =>
                    '<div class="flex justify-between items-center py-2 px-3 bg-gray-50 rounded-lg"><span class="text-sm truncate">' +
                    (p.name || '').replace(/</g, '&lt;') +
                    ' (' +
                    (p.sku || '') +
                    ')</span><button type="button" class="sf-remove-related text-red-600 text-sm" data-id="' +
                    p.id +
                    '">×</button></div>'
            )
            .join('');
        listEl.querySelectorAll('.sf-remove-related').forEach((btn) => {
            btn.addEventListener('click', () => {
                sfSelectedRelated = sfSelectedRelated.filter((x) => String(x.id) !== btn.dataset.id);
                renderRelatedListUi();
            });
        });
        if (hiddenEl) {
            hiddenEl.value = JSON.stringify(sfSelectedRelated.map((x) => x.id));
        }
    }

    function initDrawerRelated() {
        if (relatedPickerInited) {
            renderRelatedListUi();
            return;
        }
        relatedPickerInited = true;
        const listEl = $('#sf-drawer-related-list');
        const hiddenEl = $('#sf-drawer-related-ids');
        const addBtn = $('#sf-drawer-add-related');
        const modal = $('#sf-product-search-modal');
        const searchInput = $('#sf-product-search-input');
        const resultsEl = $('#sf-product-search-results');
        const closeBtns = document.querySelectorAll('.sf-product-search-close');

        renderRelatedListUi();

        function bindProductResults(products) {
            if (!resultsEl) {
                return;
            }
            resultsEl.innerHTML = (products || [])
                .map((p) => {
                    if (sfSelectedRelated.some((x) => x.id == p.id)) {
                        return '';
                    }
                    return (
                        '<div class="sf-product-result flex justify-between items-center py-2 px-3 rounded hover:bg-gray-50 cursor-pointer" data-id="' +
                        p.id +
                        '" data-name="' +
                        (p.name || '').replace(/"/g, '&quot;') +
                        '" data-sku="' +
                        (p.sku || '').replace(/"/g, '&quot;') +
                        '"><span class="text-sm">' +
                        (p.name || '').replace(/</g, '&lt;') +
                        ' (' +
                        (p.sku || '') +
                        ')</span><span class="text-xs text-teal-600">+</span></div>'
                    );
                })
                .filter(Boolean)
                .join('');
            resultsEl.querySelectorAll('.sf-product-result').forEach((el) => {
                el.addEventListener('click', () => {
                    sfSelectedRelated.push({
                        id: parseInt(el.dataset.id, 10),
                        name: el.dataset.name || '',
                        sku: el.dataset.sku || '',
                    });
                    renderRelatedListUi();
                    el.remove();
                });
            });
        }

        function searchProducts(q) {
            const u = new URL(cfg.urls.productsSearch, window.location.origin);
            u.searchParams.set('search', q || '');
            u.searchParams.set('exclude_id', cfg.productId);
            fetch(u.toString())
                .then((r) => r.json())
                .then(bindProductResults)
                .catch(() => {
                    resultsEl.innerHTML = '<p class="text-sm text-gray-500">' + (i18n.loadFailed || 'Load failed') + '</p>';
                });
        }

        addBtn?.addEventListener('click', () => {
            if (!modal) {
                return;
            }
            modal.classList.add('is-open');
            searchInput.value = '';
            searchInput?.focus();
            searchProducts('');
        });
        searchInput?.addEventListener('input', () => searchProducts(searchInput.value));
        closeBtns.forEach((btn) =>
            btn.addEventListener('click', () => {
                modal?.classList.remove('is-open');
            })
        );
        modal?.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.remove('is-open');
            }
        });
    }

    function openMediaPicker() {
        const modal = $('#sf-media-picker-modal');
        const grid = $('#sf-media-picker-grid');
        if (!modal || !grid) {
            return;
        }
        modal.classList.add('is-open');
        grid.innerHTML = '<div class="col-span-full text-center py-8 text-gray-500">' + (i18n.loading || 'Loading…') + '</div>';
        const pickerUrl = new URL(cfg.urls.mediaPicker, window.location.origin);
        pickerUrl.searchParams.set('page', '1');
        pickerUrl.searchParams.set('per_page', '24');
        pickerUrl.searchParams.set('type', 'image');
        fetch(pickerUrl.toString(), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
            .then((r) => r.json())
            .then((res) => {
                grid.innerHTML = '';
                (res.data || []).forEach((m) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className =
                        'block w-full aspect-square rounded-xl overflow-hidden border-2 border-transparent hover:border-teal-500';
                    btn.innerHTML =
                        '<img src="' + (m.thumb_url || m.url) + '" alt="" class="w-full h-full object-cover">';
                    btn.addEventListener('click', () => {
                        if (!cfg.urls.attachGalleryImage) {
                            toast(i18n.error || 'Error', true);
                            return;
                        }
                        fetch(cfg.urls.attachGalleryImage, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': token,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify({ media_id: m.id, set_primary: true }),
                        })
                            .then((r) => r.json().then((res) => ({ ok: r.ok, res })))
                            .then(({ ok, res }) => {
                                if (!ok || !res.success) {
                                    throw new Error(res.message || i18n.error || 'Error');
                                }
                                toast(res.message || i18n.saved || 'Saved');
                                location.reload();
                            })
                            .catch((err) => toast(err.message || i18n.error, true));
                    });
                    grid.appendChild(btn);
                });
                if (!(res.data || []).length) {
                    grid.innerHTML =
                        '<div class="col-span-full text-center py-8 text-gray-500">' + (i18n.noImages || 'No images') + '</div>';
                }
            })
            .catch(() => {
                grid.innerHTML =
                    '<div class="col-span-full text-center py-8 text-red-500">' + (i18n.loadFailed || 'Load failed') + '</div>';
            });
    }

    function ensureContentEditorsReady() {
        if (!isContentTabVisible()) {
            showTab('content');
        }
        if (!initDrawerEditors()) {
            scheduleContentEditorsInit();
        } else {
            contentInited = true;
        }
    }

    function normalizeEditorHtml(selector, html) {
        const text = String(html || '').trim();
        if (!text) {
            return '';
        }
        if (text.indexOf('<') >= 0) {
            return text;
        }
        if (selector === '#sf-drawer-short-desc') {
            return '<p>' + text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</p>';
        }
        return '<p>' + text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</p>';
    }

    function setDrawerEditorHtml(selector, html) {
        if (html === undefined || html === null || html === '') {
            return;
        }
        const normalized = normalizeEditorHtml(selector, html);
        const $jq = window.jQuery;
        if (!$jq || !$jq.fn || !$jq.fn.summernote) {
            const el = document.querySelector(selector);
            if (el) {
                el.value = normalized;
            }
            return;
        }
        const $el = $jq(selector);
        if (!$el.length) {
            return;
        }
        if (!$el.data('summernote')) {
            initDrawerEditors();
        }
        if ($el.data('summernote')) {
            $el.summernote('code', normalized);
            applyProseToSummernote($el);
        } else {
            $el.val(normalized);
        }
    }

    function getAiSystemPrompt() {
        const el = document.querySelector('#sf-ai-system-prompt');
        return el ? el.value.trim() : (cfg.ai?.systemPrompt || '');
    }

    function initAiPromptUI() {
        const el = document.querySelector('#sf-ai-system-prompt');
        if (!el) {
            return;
        }
        const serverPrompt = cfg.ai?.systemPrompt || '';
        const serverVersion = cfg.ai?.promptVersion || 'sr-1500-v1';
        const saved = localStorage.getItem(AI_PROMPT_STORAGE_KEY);
        const savedVersion = localStorage.getItem(AI_PROMPT_VERSION_KEY);

        if (savedVersion !== serverVersion && savedVersion !== AI_PROMPT_CUSTOM) {
            el.value = serverPrompt;
            localStorage.setItem(AI_PROMPT_STORAGE_KEY, serverPrompt);
            localStorage.setItem(AI_PROMPT_VERSION_KEY, serverVersion);
        } else if (saved !== null) {
            el.value = saved;
        } else {
            el.value = serverPrompt;
            localStorage.setItem(AI_PROMPT_STORAGE_KEY, serverPrompt);
            localStorage.setItem(AI_PROMPT_VERSION_KEY, serverVersion);
        }

        el.addEventListener('input', () => {
            localStorage.setItem(AI_PROMPT_STORAGE_KEY, el.value);
            localStorage.setItem(AI_PROMPT_VERSION_KEY, AI_PROMPT_CUSTOM);
        });
        document.querySelector('#sf-ai-prompt-reset')?.addEventListener('click', () => {
            el.value = serverPrompt;
            localStorage.setItem(AI_PROMPT_STORAGE_KEY, serverPrompt);
            localStorage.setItem(AI_PROMPT_VERSION_KEY, serverVersion);
            toast(i18n.aiPromptResetDone || 'Default prompt loaded');
        });
    }

    function closeAiPreview() {
        document.querySelector('#sf-ai-preview-modal')?.classList.remove('is-open');
        pendingAiContent = null;
    }

    function showAiPreview(data) {
        pendingAiContent = data;
        const modal = document.querySelector('#sf-ai-preview-modal');
        const shortEl = document.querySelector('#sf-ai-preview-short');
        const descEl = document.querySelector('#sf-ai-preview-desc');
        const metaTitleEl = document.querySelector('#sf-ai-preview-meta-title');
        const metaDescEl = document.querySelector('#sf-ai-preview-meta-desc');
        if (shortEl) {
            shortEl.textContent = data.short_description || '';
        }
        if (descEl) {
            descEl.innerHTML = data.description || '';
        }
        if (metaTitleEl) {
            metaTitleEl.textContent = data.meta_title || '';
        }
        if (metaDescEl) {
            metaDescEl.textContent = data.meta_description || '';
        }
        if (modal) {
            modal.classList.add('is-open');
        }
        toast(i18n.aiPreviewReady || 'Preview ready');
    }

    function applyAiContent(data, options) {
        const silent = options && options.silent;
        ensureContentEditorsReady();
        setDrawerEditorHtml('#sf-drawer-short-desc', data.short_description);
        setDrawerEditorHtml('#sf-drawer-desc', data.description);
        const metaTitle = document.querySelector('#sf-drawer-meta-title');
        const metaDesc = document.querySelector('#sf-drawer-meta-description');
        if (metaTitle && data.meta_title) {
            metaTitle.value = data.meta_title;
        }
        if (metaDesc && data.meta_description) {
            metaDesc.value = data.meta_description;
        }
        updateSeoCounts();
        if (!silent) {
            toast(i18n.aiApplied || 'AI content applied');
        }
    }

    function collectContentPayload() {
        let short = '';
        let desc = '';
        const $jq = window.jQuery;
        const shortSn = $jq ? !!$jq('#sf-drawer-short-desc').data('summernote') : false;
        const descSn = $jq ? !!$jq('#sf-drawer-desc').data('summernote') : false;
        if ($jq?.fn.summernote) {
            if (shortSn) {
                short = $jq('#sf-drawer-short-desc').summernote('code') || '';
            } else {
                short = document.querySelector('#sf-drawer-short-desc')?.value || '';
            }
            if (descSn) {
                desc = $jq('#sf-drawer-desc').summernote('code') || '';
            } else {
                desc = document.querySelector('#sf-drawer-desc')?.value || '';
            }
        } else {
            short = document.querySelector('#sf-drawer-short-desc')?.value || '';
            desc = document.querySelector('#sf-drawer-desc')?.value || '';
        }
        return { short_description: short, description: desc };
    }

    function saveContentPayload(payload) {
        return quickUpdate(payload);
    }

    function saveContentAndSeoFromAi(data) {
        const contentPayload = collectContentPayload();
        return quickUpdate({
            short_description: contentPayload.short_description,
            description: contentPayload.description,
            meta_title: data.meta_title || document.querySelector('#sf-drawer-meta-title')?.value,
            meta_description: data.meta_description || document.querySelector('#sf-drawer-meta-description')?.value,
        });
    }

    function generateAiDescription() {
        const btn = document.querySelector('#sf-drawer-generate-ai');
        if (!btn || !cfg.urls.generateDescription) {
            return;
        }
        const prompt = getAiSystemPrompt();
        if (!prompt) {
            toast(i18n.error || 'Error', true);
            return;
        }
        btn.disabled = true;
        const prev = btn.textContent;
        btn.textContent = i18n.aiGenerating || 'Generating…';
        showTab('content');
        apiJson(cfg.urls.generateDescription, 'POST', { system_prompt: prompt })
            .then((res) => {
                if (res.data) {
                    showAiPreview(res.data);
                }
            })
            .catch((err) => toast(err.message || i18n.error, true))
            .finally(() => {
                btn.disabled = false;
                btn.textContent = prev;
            });
    }

    let imageSeoAuditData = null;
    let imageSeoEdits = {};
    let imageSeoLoaded = false;
    let imageSeoPopoverTarget = null;

    function normalizePageSrc(url) {
        if (!url || typeof url !== 'string') {
            return '';
        }
        try {
            const parsed = new URL(url, window.location.origin);
            const idx = parsed.pathname.indexOf('/storage/');
            if (idx !== -1) {
                return parsed.pathname.slice(idx);
            }
            return parsed.pathname;
        } catch (e) {
            const match = url.match(/\/storage\/[^\s"'?#]*/);
            return match ? match[0] : url;
        }
    }

    function imageSeoItemKey(issue) {
        if (issue.type === 'gallery') {
            return 'gallery:' + issue.media_id;
        }
        return 'content:' + issue.field + ':' + normalizePageSrc(issue.src || '');
    }

    function groupImageSeoIssues(issues) {
        const map = new Map();
        (issues || []).forEach((issue) => {
            const key = imageSeoItemKey(issue);
            if (!map.has(key)) {
                map.set(key, {
                    key,
                    type: issue.type,
                    media_id: issue.media_id,
                    field: issue.field,
                    src: issue.src,
                    thumbnail: issue.thumbnail,
                    current_alt: issue.current_alt || '',
                    current_title: issue.current_title || '',
                    suggested_alt: issue.suggested_alt || '',
                    messages: [],
                    severities: [],
                });
            }
            const row = map.get(key);
            row.messages.push(issue.message);
            row.severities.push(issue.severity);
            if (!row.current_alt && issue.current_alt) {
                row.current_alt = issue.current_alt;
            }
            if (!row.current_title && issue.current_title) {
                row.current_title = issue.current_title;
            }
            if (!row.suggested_alt && issue.suggested_alt) {
                row.suggested_alt = issue.suggested_alt;
            }
        });
        return Array.from(map.values());
    }

    function getImageSeoKeyFromImg(img) {
        if (!img) {
            return '';
        }
        if (img.dataset.seoType === 'gallery' && img.dataset.mediaId) {
            return 'gallery:' + img.dataset.mediaId;
        }
        if (img.dataset.seoType === 'content') {
            return 'content:' + (img.dataset.seoField || 'description') + ':' + normalizePageSrc(img.getAttribute('src') || '');
        }
        return '';
    }

    function getImageSeoGroupForImg(img) {
        const key = getImageSeoKeyFromImg(img);
        if (!key) {
            return null;
        }

        return imageSeoListRows(imageSeoAuditData || {}).find((g) => g.key === key) || null;
    }

    function resolveStorefrontLocale() {
        const fromCfg = cfg.locale || '';
        if (fromCfg) {
            return String(fromCfg).toLowerCase().replace('_', '-').startsWith('sr') ? 'sr' : fromCfg;
        }
        const fromWindow = typeof window.STOREFRONT_LOCALE === 'string' ? window.STOREFRONT_LOCALE : '';
        if (fromWindow) {
            return fromWindow.toLowerCase().replace('_', '-').startsWith('sr') ? 'sr' : fromWindow;
        }
        const htmlLang = document.documentElement.lang || '';
        return htmlLang.toLowerCase().startsWith('sr') ? 'sr' : 'sr';
    }

    function markAllSeoEditableImages() {
        document.querySelectorAll('img[data-seo-type="gallery"]').forEach((img) => {
            img.classList.add('sf-seo-editable-image');
        });
        document.querySelectorAll('.js-seo-content-zone img').forEach((img) => {
            if (!img.dataset.seoType) {
                img.dataset.seoType = 'content';
            }
            if (!img.dataset.seoField) {
                const zone = img.closest('.js-seo-content-zone');
                img.dataset.seoField = zone?.dataset.seoField || 'description';
            }
            img.classList.add('sf-seo-editable-image');
        });
    }

    function clearImageSeoHighlights() {
        document.querySelectorAll('img.sf-seo-issue-highlight').forEach((img) => {
            img.classList.remove('sf-seo-issue-highlight', 'sf-seo-issue-error', 'sf-seo-issue-warning', 'sf-seo-issue-info');
        });
        document.querySelectorAll('img.sf-seo-editable-image').forEach((img) => {
            img.classList.remove('sf-seo-editable-image');
        });
        document.querySelectorAll('.sf-seo-image-badge').forEach((badge) => badge.remove());
        document.querySelectorAll('.sf-seo-image-host').forEach((host) => {
            host.classList.remove('sf-seo-image-host', 'sf-seo-image-host--ok');
        });
    }

    function imageSeoListRows(data) {
        if (data?.images?.length) {
            return data.images;
        }

        return groupImageSeoIssues(data?.issues || []);
    }

    function buildImageSeoPayloadForImg(img, alt, title) {
        const group = getImageSeoGroupForImg(img);
        if (img.dataset.seoType === 'gallery' && img.dataset.mediaId) {
            return {
                gallery: [{ media_id: parseInt(img.dataset.mediaId, 10), alt, title }],
                content: [],
            };
        }
        if (img.dataset.seoType === 'content') {
            const field = img.dataset.seoField || group?.field || 'description';
            const src = group?.src || img.getAttribute('src') || '';
            return {
                gallery: [],
                content: [{ field, src, alt, title }],
            };
        }
        return null;
    }

    function applyImageSeoToDom(img, alt, title) {
        if (!img) {
            return;
        }
        img.setAttribute('alt', alt || '');
        if (title) {
            img.setAttribute('title', title);
        } else {
            img.removeAttribute('title');
        }
    }

    function saveSingleImageSeo(img, alt, title) {
        const payload = buildImageSeoPayloadForImg(img, alt, title);
        if (!payload || !cfg.urls.updateImageSeo) {
            return Promise.reject(new Error(i18n.error || 'Error'));
        }
        return apiJson(cfg.urls.updateImageSeo, 'PATCH', payload).then((res) => {
            applyImageSeoToDom(img, alt, title);
            if (res.data) {
                imageSeoAuditData = res.data;
                updateImageSeoScore(imageSeoAuditData);
                renderImageSeoList(imageSeoAuditData);
            }
            return res;
        });
    }

    function getContentImageSurroundingText(img) {
        if (!img || img.dataset.seoType !== 'content') {
            return '';
        }
        const block =
            img.closest('p, li, td, th, figcaption, h2, h3, h4, blockquote') || img.parentElement;
        if (block) {
            const text = (block.textContent || '').replace(/\s+/g, ' ').trim();
            if (text) {
                return text.length > 600 ? text.slice(0, 597) + '…' : text;
            }
        }
        const parts = [];
        let prev = img.previousElementSibling;
        let count = 0;
        while (prev && count < 2) {
            const t = (prev.textContent || '').replace(/\s+/g, ' ').trim();
            if (t) {
                parts.unshift(t);
                count++;
            }
            prev = prev.previousElementSibling;
        }
        let next = img.nextElementSibling;
        count = 0;
        while (next && count < 2) {
            const t = (next.textContent || '').replace(/\s+/g, ' ').trim();
            if (t) {
                parts.push(t);
                count++;
            }
            next = next.nextElementSibling;
        }
        const combined = parts.join(' ').trim();
        return combined.length > 600 ? combined.slice(0, 597) + '…' : combined;
    }

    function buildImageSeoAiRequestPayload(img) {
        if (!img) {
            return null;
        }
        const locale = resolveStorefrontLocale();
        if (img.dataset.seoType === 'gallery' && img.dataset.mediaId) {
            return {
                type: 'gallery',
                media_id: parseInt(img.dataset.mediaId, 10),
                locale,
            };
        }
        if (img.dataset.seoType === 'content') {
            const payload = {
                type: 'content',
                field: img.dataset.seoField || 'description',
                src: img.getAttribute('src') || '',
                locale,
            };
            const surrounding = getContentImageSurroundingText(img);
            if (surrounding) {
                payload.surrounding_text = surrounding;
            }
            return payload;
        }

        return null;
    }

    function requestImageSeoAiSuggestion(img) {
        if (!cfg.features?.imageSeoAi || !cfg.urls.suggestImageSeo) {
            return Promise.reject(new Error(i18n.aiNotConfigured || i18n.error || 'AI not configured'));
        }
        const payload = buildImageSeoAiRequestPayload(img);
        if (!payload) {
            return Promise.reject(new Error(i18n.error || 'Invalid image'));
        }
        return apiJson(cfg.urls.suggestImageSeo, 'POST', payload).then((res) => {
            if (!res.data) {
                throw new Error(res.message || i18n.error || 'Error');
            }
            return res.data;
        });
    }

    function applyImageSeoAiFields(alt, title, key) {
        const altEl = $('#sf-image-seo-popover-alt');
        const titleEl = $('#sf-image-seo-popover-title-input');
        if (altEl && alt !== undefined) {
            altEl.value = alt;
        }
        if (titleEl && title !== undefined) {
            titleEl.value = title;
        }
        if (key) {
            const listAlt = document.querySelector('.sf-image-seo-alt[data-seo-key="' + key + '"]');
            const listTitle = document.querySelector('.sf-image-seo-title[data-seo-key="' + key + '"]');
            if (listAlt && alt !== undefined) {
                listAlt.value = alt;
            }
            if (listTitle && title !== undefined) {
                listTitle.value = title;
            }
            if (!imageSeoEdits[key]) {
                imageSeoEdits[key] = {};
            }
            if (alt !== undefined) {
                imageSeoEdits[key].alt = alt;
            }
            if (title !== undefined) {
                imageSeoEdits[key].title = title;
            }
        }
    }

    function runImageSeoAiSuggest(triggerBtn, img) {
        const target = img || imageSeoPopoverTarget;
        if (!target) {
            return;
        }
        const btn = triggerBtn;
        const prev = btn?.textContent;
        if (btn) {
            btn.disabled = true;
            btn.textContent = i18n.imageSeoAiGenerating || i18n.aiGenerating || 'Generating…';
        }
        requestImageSeoAiSuggestion(target)
            .then((data) => {
                const key = getImageSeoKeyFromImg(target);
                applyImageSeoAiFields(data.alt ?? '', data.title ?? '', key);
                toast(i18n.imageSeoAiReady || 'AI suggestion applied');
            })
            .catch((err) => toast(err.message || i18n.error, true))
            .finally(() => {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = prev;
                }
            });
    }

    function updateImageSeoScore(data) {
        const valueEl = $('#sf-image-seo-score-value');
        const labelEl = $('#sf-image-seo-score-label');
        if (!data || !valueEl || !labelEl) {
            return;
        }
        valueEl.textContent = (data.score ?? 0) + '%';
        const tpl = i18n.imageSeoScore || ':ok of :total OK (:score%)';
        labelEl.textContent = tpl
            .replace(':ok', String(data.ok_count ?? 0))
            .replace(':total', String(data.total ?? 0))
            .replace(':score', String(data.score ?? 0));
        valueEl.classList.toggle('sf-image-seo-score-value--ok', (data.score ?? 0) >= 100);
        valueEl.classList.toggle('sf-image-seo-score-value--warn', (data.score ?? 0) < 100 && (data.score ?? 0) >= 50);
        valueEl.classList.toggle('sf-image-seo-score-value--bad', (data.score ?? 0) < 50);
    }

    function renderImageSeoList(data) {
        const listEl = $('#sf-image-seo-list');
        const emptyEl = $('#sf-image-seo-empty');
        if (!listEl) {
            return;
        }
        const groups = imageSeoListRows(data);
        listEl.innerHTML = '';
        if (groups.length === 0) {
            emptyEl?.classList.remove('hidden');
            markAllSeoEditableImages();
            return;
        }
        emptyEl?.classList.add('hidden');
        groups.forEach((group) => {
            const edit = imageSeoEdits[group.key] || {};
            const altVal = edit.alt !== undefined ? edit.alt : group.current_alt;
            const titleVal = edit.title !== undefined ? edit.title : group.current_title;
            const severities = group.severities || [];
            const worst =
                group.status === 'ok' || severities.length === 0
                    ? 'ok'
                    : severities.includes('error')
                      ? 'error'
                      : severities.includes('warning')
                        ? 'warning'
                        : 'info';
            const card = document.createElement('div');
            card.className = 'sf-image-seo-card sf-image-seo-card--' + worst;
            card.dataset.seoKey = group.key;
            const typeLabel = group.type === 'gallery' ? (i18n.imageSeoGallery || 'Gallery') : (i18n.imageSeoContent || 'Content');
            const thumb = group.thumbnail
                ? '<img src="' + group.thumbnail + '" alt="" class="sf-image-seo-card-thumb">'
                : '';
            card.innerHTML =
                '<div class="sf-image-seo-card-head">' +
                thumb +
                '<div><strong>' + typeLabel + '</strong>' +
                '<p class="sf-image-seo-card-msg">' +
                (group.messages?.length ? group.messages.join(' · ') : i18n.imageSeoAllOk || 'OK') +
                '</p></div></div>' +
                '<div class="sf-field"><label class="sf-field-label">' + (i18n.imageAlt || 'Alt') + '</label>' +
                '<input type="text" class="sf-image-seo-alt" data-seo-key="' + group.key + '" maxlength="125" value="' +
                (altVal || '').replace(/"/g, '&quot;') +
                '">' +
                '<p class="sf-image-seo-field-hint">' +
                (i18n.imageAltHint || '') +
                '</p></div>' +
                '<div class="sf-field"><label class="sf-field-label">' + (i18n.imageTitle || 'Title') + '</label>' +
                '<input type="text" class="sf-image-seo-title" data-seo-key="' + group.key + '" maxlength="255" value="' +
                (titleVal || '').replace(/"/g, '&quot;') +
                '">' +
                '<p class="sf-image-seo-field-hint">' +
                (i18n.imageTitleHint || '') +
                '</p></div>' +
                (group.suggested_alt
                    ? '<button type="button" class="sf-drawer-btn-outline sf-image-seo-suggest" data-seo-key="' +
                      group.key +
                      '" data-suggest="' +
                      group.suggested_alt.replace(/"/g, '&quot;') +
                      '">' +
                      (i18n.imageSeoUseSuggestion || 'Use suggestion') +
                      '</button>'
                    : '') +
                (cfg.features?.imageSeoAi
                    ? '<button type="button" class="sf-drawer-btn-outline sf-image-seo-ai" data-seo-key="' +
                      group.key +
                      '" data-seo-type="' +
                      group.type +
                      '"' +
                      (group.type === 'gallery'
                          ? ' data-media-id="' + group.media_id + '"'
                          : ' data-seo-field="' + (group.field || '') + '" data-src="' + (group.src || '').replace(/"/g, '&quot;') + '"') +
                      '>' +
                      (i18n.imageSeoAiSuggest || 'AI suggestion') +
                      '</button>'
                    : '') +
                '<button type="button" class="sf-drawer-btn-outline sf-image-seo-scroll" data-seo-key="' +
                group.key +
                '">' +
                (i18n.view || 'View') +
                '</button>';
            listEl.appendChild(card);
        });
        listEl.querySelectorAll('.sf-image-seo-alt, .sf-image-seo-title').forEach((input) => {
            input.addEventListener('input', () => {
                const key = input.dataset.seoKey;
                if (!imageSeoEdits[key]) {
                    imageSeoEdits[key] = {};
                }
                if (input.classList.contains('sf-image-seo-alt')) {
                    imageSeoEdits[key].alt = input.value;
                } else {
                    imageSeoEdits[key].title = input.value;
                }
            });
        });
        listEl.querySelectorAll('.sf-image-seo-suggest').forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.dataset.seoKey;
                const altInput = listEl.querySelector('.sf-image-seo-alt[data-seo-key="' + key + '"]');
                if (altInput) {
                    altInput.value = btn.dataset.suggest || '';
                    if (!imageSeoEdits[key]) {
                        imageSeoEdits[key] = {};
                    }
                    imageSeoEdits[key].alt = altInput.value;
                }
            });
        });
        listEl.querySelectorAll('.sf-image-seo-scroll').forEach((btn) => {
            btn.addEventListener('click', () => scrollToImageSeoItem(btn.dataset.seoKey));
        });
        listEl.querySelectorAll('.sf-image-seo-ai').forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.dataset.seoKey;
                let img = null;
                if (btn.dataset.seoType === 'gallery' && btn.dataset.mediaId) {
                    img = document.querySelector(
                        'img[data-seo-type="gallery"][data-media-id="' + btn.dataset.mediaId + '"]'
                    );
                } else if (btn.dataset.seoType === 'content') {
                    const field = btn.dataset.seoField || 'description';
                    const src = btn.dataset.src || '';
                    const zone = document.querySelector('.js-seo-content-zone[data-seo-field="' + field + '"]');
                    if (zone) {
                        img = Array.from(zone.querySelectorAll('img')).find(
                            (node) => normalizePageSrc(node.getAttribute('src') || '') === normalizePageSrc(src)
                        );
                    }
                }
                if (!img) {
                    toast(i18n.error || 'Image not found', true);
                    return;
                }
                runImageSeoAiSuggest(btn, img);
            });
        });
        applyImageSeoHighlights(data);
        markAllSeoEditableImages();
    }

    function findPageImageForKey(key) {
        const group = imageSeoListRows(imageSeoAuditData || {}).find((g) => g.key === key);
        if (!group) {
            return null;
        }
        if (group.type === 'gallery') {
            return document.querySelector('img[data-seo-type="gallery"][data-media-id="' + group.media_id + '"]');
        }
        const src = normalizePageSrc(group.src || '');
        const zone = document.querySelector('.js-seo-content-zone[data-seo-field="' + group.field + '"]');
        if (!zone) {
            return null;
        }
        return Array.from(zone.querySelectorAll('img')).find((img) => normalizePageSrc(img.getAttribute('src') || '') === src) || null;
    }

    function scrollToImageSeoItem(key) {
        const img = findPageImageForKey(key);
        if (!img) {
            return;
        }
        img.scrollIntoView({ behavior: 'smooth', block: 'center' });
        img.classList.add('sf-seo-flash');
        setTimeout(() => img.classList.remove('sf-seo-flash'), 1800);
    }

    function applyImageSeoHighlights(data) {
        clearImageSeoHighlights();
        if (!imageSeoLoaded || cfg.features?.imageSeo === false) {
            return;
        }
        const highlightCb = $('#sf-image-seo-highlight');
        if (highlightCb && !highlightCb.checked) {
            markAllSeoEditableImages();

            return;
        }

        const rows = imageSeoListRows(data);
        rows.forEach((group) => {
            const img = findPageImageForKey(group.key);
            if (!img) {
                return;
            }
            const severities = group.severities || [];
            const hasIssue = group.status === 'issue' || severities.length > 0;
            const worst = !hasIssue
                ? 'ok'
                : severities.includes('error')
                  ? 'error'
                  : severities.includes('warning')
                    ? 'warning'
                    : 'info';

            img.classList.add('sf-seo-editable-image');
            if (hasIssue) {
                img.classList.add('sf-seo-issue-highlight', 'sf-seo-issue-' + worst);
            }

            const host = img.parentElement;
            if (host) {
                host.classList.add('sf-seo-image-host');
                if (!hasIssue) {
                    host.classList.add('sf-seo-image-host--ok');
                }
                let badge = host.querySelector(':scope > .sf-seo-image-badge');
                if (!badge) {
                    badge = document.createElement('span');
                    badge.setAttribute('aria-hidden', 'true');
                    host.appendChild(badge);
                }
                badge.textContent = hasIssue ? (worst === 'error' ? '!' : 'ALT') : '✎';
                badge.className = 'sf-seo-image-badge sf-seo-image-badge--' + worst;
            }
        });

        markAllSeoEditableImages();
    }

    function tagContentImages() {
        document.querySelectorAll('.js-seo-content-zone').forEach((zone) => {
            const field = zone.dataset.seoField || '';
            zone.querySelectorAll('img').forEach((img) => {
                img.dataset.seoType = 'content';
                img.dataset.seoField = field;
            });
        });
    }

    function loadImageSeoAudit(force) {
        if (!cfg.urls.imageSeoAudit) {
            return;
        }
        if (imageSeoLoaded && !force) {
            updateImageSeoScore(imageSeoAuditData);
            renderImageSeoList(imageSeoAuditData);
            return;
        }
        const labelEl = $('#sf-image-seo-score-label');
        if (labelEl) {
            labelEl.textContent = i18n.imageSeoLoading || 'Checking…';
        }
        fetch(cfg.urls.imageSeoAudit, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then((r) => r.json())
            .then((res) => {
                if (!res.success || !res.data) {
                    throw new Error(res.message || i18n.error || 'Error');
                }
                imageSeoAuditData = res.data;
                imageSeoLoaded = true;
                tagContentImages();
                updateImageSeoScore(imageSeoAuditData);
                renderImageSeoList(imageSeoAuditData);
                setTimeout(
                    () =>
                        toast(
                            i18n.imageSeoInlineHint ||
                                'Click any product image to edit ALT and title.',
                            false
                        ),
                    800
                );
            })
            .catch((err) => toast(err.message || i18n.error, true));
    }

    function collectImageSeoPayload() {
        const gallery = [];
        const content = [];
        const rowSource = imageSeoListRows(imageSeoAuditData || {});
        document.querySelectorAll('.sf-image-seo-card').forEach((card) => {
            const key = card.dataset.seoKey;
            const group = rowSource.find((g) => g.key === key);
            if (!group) {
                return;
            }
            const alt = card.querySelector('.sf-image-seo-alt')?.value ?? group.current_alt;
            const title = card.querySelector('.sf-image-seo-title')?.value ?? group.current_title;
            if (group.type === 'gallery') {
                gallery.push({ media_id: group.media_id, alt, title });
            } else {
                content.push({ field: group.field, src: group.src, alt, title });
            }
        });
        return { gallery, content };
    }

    function saveImageSeo() {
        if (!cfg.urls.updateImageSeo) {
            return Promise.reject(new Error(i18n.error || 'Error'));
        }
        const payload = collectImageSeoPayload();
        return apiJson(cfg.urls.updateImageSeo, 'PATCH', payload).then((res) => {
            imageSeoEdits = {};
            if (res.data) {
                imageSeoAuditData = res.data;
                updateImageSeoScore(imageSeoAuditData);
                renderImageSeoList(imageSeoAuditData);
            }
            return res;
        });
    }

    function openImageSeoPopover(img) {
        const pop = $('#sf-image-seo-popover');
        if (!pop || !img) {
            return;
        }
        imageSeoPopoverTarget = img;
        const group = getImageSeoGroupForImg(img);
        const altEl = $('#sf-image-seo-popover-alt');
        const titleEl = $('#sf-image-seo-popover-title-input');
        const titleHeading = $('#sf-image-seo-popover-title');
        const suggestBtn = $('#sf-image-seo-popover-suggest');
        const aiBtn = $('#sf-image-seo-popover-ai');
        if (titleHeading) {
            titleHeading.textContent =
                img.dataset.seoType === 'gallery'
                    ? i18n.imageSeoGallery || 'Gallery'
                    : i18n.imageSeoContent || 'Content image';
        }
        if (altEl) {
            altEl.value = img.getAttribute('alt') || group?.current_alt || '';
        }
        if (titleEl) {
            titleEl.value = img.getAttribute('title') || group?.current_title || '';
        }
        if (suggestBtn) {
            const suggestion = group?.suggested_alt || '';
            suggestBtn.hidden = !suggestion;
            suggestBtn.dataset.suggest = suggestion;
        }
        if (aiBtn) {
            aiBtn.hidden = !cfg.features?.imageSeoAi;
        }
        pop.classList.remove('hidden');
        pop.setAttribute('aria-hidden', 'false');
        altEl?.focus();
        altEl?.select();
    }

    function closeImageSeoPopover() {
        const pop = $('#sf-image-seo-popover');
        if (pop) {
            pop.classList.add('hidden');
            pop.setAttribute('aria-hidden', 'true');
        }
        imageSeoPopoverTarget = null;
    }

    function saveImageSeoFromPopover() {
        const img = imageSeoPopoverTarget;
        if (!img) {
            return;
        }
        const alt = ($('#sf-image-seo-popover-alt')?.value ?? '').trim();
        const title = ($('#sf-image-seo-popover-title-input')?.value ?? '').trim();
        const saveBtn = $('#sf-image-seo-popover-save');
        if (saveBtn) {
            saveBtn.disabled = true;
        }
        saveSingleImageSeo(img, alt, title)
            .then(() => {
                toast(i18n.imageSeoSaved || 'Saved');
                closeImageSeoPopover();
            })
            .catch((err) => toast(err.message || i18n.error, true))
            .finally(() => {
                if (saveBtn) {
                    saveBtn.disabled = false;
                }
            });
    }

    function initImageSeoPageClicks() {
        document.body.addEventListener(
            'click',
            (e) => {
                if (!cfg.features?.imageSeo || !imageSeoLoaded) {
                    return;
                }
                const img = e.target.closest('img.sf-seo-editable-image');
                if (!img || !document.getElementById('sf-product-drawer')) {
                    return;
                }
                if (e.target.closest('a,button,video,iframe')) {
                    return;
                }
                e.preventDefault();
                e.stopPropagation();
                openImageSeoPopover(img);
            },
            true
        );
        $('#sf-image-seo-popover')?.addEventListener('click', (e) => {
            if (e.target.id === 'sf-image-seo-popover') {
                closeImageSeoPopover();
            }
        });
    }

    function initInlineImageSeo() {
        if (!cfg.features?.imageSeo || !cfg.urls?.imageSeoAudit) {
            return;
        }
        document.body.classList.add('sf-image-seo-inline-active');
        const highlightCb = $('#sf-image-seo-highlight');
        if (highlightCb) {
            highlightCb.checked = true;
        }
        tagContentImages();
        initImageSeoPageClicks();
        loadImageSeoAudit();
    }

    const SF_BLOCK_SELECTOR = 'p,h1,h2,h3,h4,h5,h6,blockquote,figcaption,ul,ol,table';
    const SF_CONTAINER_BLOCK_TAGS = new Set(['ul', 'ol', 'table']);
    let sfBlockEditState = null;

    function tagContentBlocks(zone) {
        if (!zone) {
            return;
        }
        const blocks = [];
        zone.querySelectorAll(SF_BLOCK_SELECTOR).forEach((el) => {
            const parentBlock = el.parentElement?.closest(SF_BLOCK_SELECTOR);
            if (parentBlock && parentBlock.closest('.js-seo-content-zone') === zone && SF_CONTAINER_BLOCK_TAGS.has(parentBlock.tagName.toLowerCase())) {
                return;
            }
            blocks.push(el);
        });
        blocks.forEach((el, index) => {
            el.dataset.sfBlockIndex = String(index);
            el.dataset.sfBlockTag = el.tagName.toLowerCase();
            el.classList.add('sf-editable-block');
        });
    }

    function resolveEditableBlock(target) {
        if (!target) {
            return null;
        }
        let block = target.closest('.sf-editable-block');
        if (block) {
            return block;
        }
        const cell = target.closest('td,th');
        if (cell) {
            block = cell.closest('table.sf-editable-block');
            if (block) {
                return block;
            }
        }
        const li = target.closest('li');
        if (li) {
            block = li.closest('ul.sf-editable-block, ol.sf-editable-block');
            if (block) {
                return block;
            }
        }
        return null;
    }

    function retagContentZone(zone) {
        if (!zone) {
            return;
        }
        zone.querySelectorAll('.sf-editable-block').forEach((el) => {
            el.classList.remove('sf-editable-block', 'sf-block-editing');
            delete el.dataset.sfBlockIndex;
            delete el.dataset.sfBlockTag;
        });
        tagContentBlocks(zone);
    }

    function destroyBlockSummernote() {
        const $jq = window.jQuery;
        const $el = $jq ? $jq('#sf-block-edit-summernote') : null;
        if ($el?.length && $el.data('summernote')) {
            $el.summernote('destroy');
        }
    }

    function ensureBlockEditPopover() {
        let pop = $('#sf-block-edit-popover');
        if (pop) {
            return pop;
        }
        pop = document.createElement('div');
        pop.id = 'sf-block-edit-popover';
        pop.className = 'sf-block-edit-popover hidden';
        pop.innerHTML =
            '<div class="sf-block-edit-popover-card">' +
            '<div class="sf-block-edit-popover-header">' +
            '<span class="sf-block-edit-popover-title" id="sf-block-edit-popover-title"></span>' +
            '<button type="button" class="sf-block-edit-popover-close" id="sf-block-edit-popover-close" aria-label="Close">&times;</button>' +
            '</div>' +
            '<div class="sf-block-list-actions hidden" id="sf-block-list-actions">' +
            '<button type="button" id="sf-block-list-add" class="sf-drawer-btn-outline">' +
            (i18n.contentBlockListAdd || '+ Add item') +
            '</button>' +
            '<button type="button" id="sf-block-list-remove" class="sf-drawer-btn-outline">' +
            (i18n.contentBlockListRemove || 'Remove last') +
            '</button></div>' +
            '<textarea id="sf-block-edit-summernote" class="sf-block-edit-summernote"></textarea>' +
            '<div class="sf-block-edit-popover-actions">' +
            '<button type="button" id="sf-block-edit-cancel" class="sf-drawer-btn-outline">' +
            (i18n.contentBlockCancel || 'Cancel') +
            '</button>' +
            '<button type="button" id="sf-block-edit-save" class="sf-drawer-btn-primary">' +
            (i18n.contentBlockSave || 'Save') +
            '</button></div></div>';
        document.body.appendChild(pop);
        pop.querySelector('.sf-block-edit-popover-card')?.addEventListener('click', (e) => {
            e.stopPropagation();
        });
        pop.addEventListener('click', (e) => {
            if (e.target === pop) {
                cancelBlockEdit();
            }
        });
        $('#sf-block-edit-popover-close')?.addEventListener('click', cancelBlockEdit);
        $('#sf-block-edit-cancel')?.addEventListener('click', cancelBlockEdit);
        $('#sf-block-edit-save')?.addEventListener('click', saveBlockEdit);
        $('#sf-block-list-add')?.addEventListener('click', addBlockListItem);
        $('#sf-block-list-remove')?.addEventListener('click', removeBlockListItem);
        return pop;
    }

    function positionBlockEditPopover() {
        ensureBlockEditPopover();
    }

    function finishBlockEditUI() {
        const pop = $('#sf-block-edit-popover');
        if (pop) {
            pop.classList.add('hidden');
        }
        const listActions = $('#sf-block-list-actions');
        if (listActions) {
            listActions.classList.add('hidden');
        }
        document.removeEventListener('keydown', onBlockEditKeydown);
        destroyBlockSummernote();
        if (sfBlockEditState?.block) {
            sfBlockEditState.block.classList.remove('sf-block-editing');
        }
        sfBlockEditState = null;
    }

    function blockEditorInitialHtml(block) {
        const tag = (block.dataset.sfBlockTag || block.tagName).toLowerCase();
        if (SF_CONTAINER_BLOCK_TAGS.has(tag)) {
            return block.outerHTML;
        }
        return block.innerHTML;
    }

    function buildBlockHtmlFromEditor(block, editedHtml) {
        const tag = (block.dataset.sfBlockTag || block.tagName).toLowerCase();
        const trimmed = (editedHtml || '').trim();
        if (SF_CONTAINER_BLOCK_TAGS.has(tag)) {
            const wrapper = document.createElement('div');
            wrapper.innerHTML = trimmed;
            const root = wrapper.firstElementChild;
            return root ? root.outerHTML : trimmed;
        }
        const clone = block.cloneNode(false);
        clone.innerHTML = trimmed;
        return clone.outerHTML;
    }

    function getBlockSummernoteCode() {
        const $jq = window.jQuery;
        const $el = $jq ? $jq('#sf-block-edit-summernote') : null;
        if (!$el?.length || !$el.data('summernote')) {
            return '';
        }
        return $el.summernote('code') || '';
    }

    function setBlockSummernoteCode(html) {
        const $jq = window.jQuery;
        const $el = $jq ? $jq('#sf-block-edit-summernote') : null;
        if (!$el?.length || !$el.data('summernote')) {
            return;
        }
        $el.summernote('code', html);
    }

    function addBlockListItem() {
        const code = getBlockSummernoteCode();
        const wrapper = document.createElement('div');
        wrapper.innerHTML = code;
        const list = wrapper.querySelector('ul,ol');
        if (!list) {
            return;
        }
        const li = document.createElement('li');
        li.innerHTML = '&nbsp;';
        list.appendChild(li);
        setBlockSummernoteCode(wrapper.innerHTML);
    }

    function removeBlockListItem() {
        const code = getBlockSummernoteCode();
        const wrapper = document.createElement('div');
        wrapper.innerHTML = code;
        const list = wrapper.querySelector('ul,ol');
        if (!list) {
            return;
        }
        const items = list.querySelectorAll(':scope > li');
        if (items.length <= 1) {
            return;
        }
        items[items.length - 1].remove();
        setBlockSummernoteCode(wrapper.innerHTML);
    }

    function initBlockSummernote(block) {
        const $jq = window.jQuery;
        if (!$jq?.fn?.summernote) {
            toast(i18n.error || 'Editor unavailable', true);
            return false;
        }
        destroyBlockSummernote();
        const $el = $jq('#sf-block-edit-summernote');
        if (!$el.length) {
            return false;
        }
        $el.summernote({
            height: 220,
            dialogsInBody: true,
            disableDragAndDrop: true,
            toolbar: SUMMERNOTE_TOOLBAR_BLOCK,
            callbacks: {
                onImageUpload: uploadImgToEditor('#sf-block-edit-summernote'),
            },
        });
        $el.next('.note-editor').find('.note-editable').addClass('prose-product prose-product--rich');
        $el.summernote('code', blockEditorInitialHtml(block));
        return true;
    }

    function onBlockEditKeydown(e) {
        if (!sfBlockEditState) {
            return;
        }
        if (e.key === 'Escape') {
            e.preventDefault();
            cancelBlockEdit();
        } else if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
            e.preventDefault();
            saveBlockEdit();
        }
    }

    function startBlockEdit(block) {
        if (!block || sfBlockEditState || !cfg.urls.updateContentBlock) {
            return;
        }
        const zone = block.closest('.js-seo-content-zone');
        if (!zone) {
            return;
        }
        const field = zone.dataset.seoField || 'description';
        const blockIndex = parseInt(block.dataset.sfBlockIndex || '-1', 10);
        if (blockIndex < 0) {
            return;
        }
        const blockTag = (block.dataset.sfBlockTag || block.tagName).toLowerCase();

        sfBlockEditState = {
            block,
            zone,
            field,
            blockIndex,
            blockTag,
            originalHtml: block.outerHTML,
        };

        block.classList.add('sf-block-editing');
        const pop = ensureBlockEditPopover();
        const title = $('#sf-block-edit-popover-title');
        if (title) {
            title.textContent = i18n.contentBlockEditing || 'Editing…';
        }
        const listActions = $('#sf-block-list-actions');
        if (listActions) {
            listActions.classList.toggle('hidden', blockTag !== 'ul' && blockTag !== 'ol');
        }
        pop.classList.remove('hidden');
        positionBlockEditPopover();
        if (!initBlockSummernote(block)) {
            sfBlockEditState = null;
            block.classList.remove('sf-block-editing');
            pop.classList.add('hidden');
            return;
        }
        document.addEventListener('keydown', onBlockEditKeydown);
    }

    function cancelBlockEdit() {
        if (!sfBlockEditState) {
            return;
        }
        const { block, zone, originalHtml } = sfBlockEditState;
        block.outerHTML = originalHtml;
        retagContentZone(zone);
        finishBlockEditUI();
    }

    function saveBlockEdit() {
        if (!sfBlockEditState || !cfg.urls.updateContentBlock) {
            return;
        }
        const { block, zone, field, blockIndex } = sfBlockEditState;
        const saveBtn = $('#sf-block-edit-save');
        if (saveBtn) {
            saveBtn.disabled = true;
        }
        const html = buildBlockHtmlFromEditor(block, getBlockSummernoteCode());

        apiJson(cfg.urls.updateContentBlock, 'PATCH', {
            field,
            block_index: blockIndex,
            html,
        })
            .then(() => {
                block.outerHTML = html;
                toast(i18n.contentBlockSaved || 'Saved');
                retagContentZone(zone);
                finishBlockEditUI();
            })
            .catch((err) => toast(err.message || i18n.error, true))
            .finally(() => {
                if (saveBtn) {
                    saveBtn.disabled = false;
                }
            });
    }

    function initFastBlockEdit() {
        if (!cfg.features?.fastBlockEdit || !cfg.urls.updateContentBlock) {
            return;
        }

        document.body.classList.add('sf-fast-edit-active');
        document.querySelectorAll('.js-seo-content-zone').forEach(tagContentBlocks);

        document.body.addEventListener('dblclick', (e) => {
            const block = resolveEditableBlock(e.target);
            if (!block || block.closest('#sf-product-drawer') || block.closest('.note-editor') || block.closest('#sf-block-edit-popover')) {
                return;
            }
            if (e.target.closest('img,a,button,video,iframe')) {
                return;
            }
            e.preventDefault();
            e.stopPropagation();
            if (sfBlockEditState) {
                cancelBlockEdit();
            }
            closeScalarEditPopover();
            startBlockEdit(block);
        });

        window.addEventListener(
            'scroll',
            () => {
                if (sfBlockEditState) {
                    positionBlockEditPopover();
                }
            },
            true
        );

    }

    let sfScalarEditTarget = null;

    const SF_SCALAR_FIELD_LABELS = {
        name: () => i18n.inlineEditFieldName || 'Product name',
        sku: () => i18n.inlineEditFieldSku || 'SKU',
        price: () => i18n.inlineEditFieldPrice || 'Regular price',
        special_price: () => i18n.inlineEditFieldSpecialPrice || 'Sale price',
    };

    function formatStorefrontPrice(value) {
        const num = parseFloat(value);
        if (Number.isNaN(num)) {
            return String(value ?? '');
        }
        const cur = cfg.currency || '';
        return num.toFixed(2) + (cur ? ' ' + cur : '');
    }

    function ensureScalarEditPopover() {
        let pop = $('#sf-scalar-edit-popover');
        if (pop) {
            return pop;
        }
        pop = document.createElement('div');
        pop.id = 'sf-scalar-edit-popover';
        pop.className = 'sf-scalar-edit-popover hidden';
        pop.innerHTML =
            '<div class="sf-scalar-edit-popover-card">' +
            '<button type="button" class="sf-scalar-edit-popover-close" id="sf-scalar-edit-popover-close" aria-label="Close">&times;</button>' +
            '<h4 class="sf-scalar-edit-popover-title" id="sf-scalar-edit-popover-title"></h4>' +
            '<div class="sf-field"><input type="text" id="sf-scalar-edit-input" class="sf-scalar-edit-input"></div>' +
            '<p class="sf-scalar-edit-feedback hidden" id="sf-scalar-edit-feedback"></p>' +
            '<div class="sf-scalar-edit-actions">' +
            '<button type="button" id="sf-scalar-edit-cancel" class="sf-drawer-btn-outline">' +
            (i18n.contentBlockCancel || 'Cancel') +
            '</button>' +
            '<button type="button" id="sf-scalar-edit-save" class="sf-drawer-btn-primary">' +
            (i18n.contentBlockSave || 'Save') +
            '</button></div></div>';
        document.body.appendChild(pop);
        $('#sf-scalar-edit-popover-close')?.addEventListener('click', closeScalarEditPopover);
        $('#sf-scalar-edit-cancel')?.addEventListener('click', closeScalarEditPopover);
        $('#sf-scalar-edit-save')?.addEventListener('click', saveScalarEdit);
        $('#sf-scalar-edit-input')?.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                e.preventDefault();
                closeScalarEditPopover();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                saveScalarEdit();
            }
        });
        return pop;
    }

    function positionScalarPopover(anchor) {
        const pop = ensureScalarEditPopover();
        const rect = anchor.getBoundingClientRect();
        pop.style.top = Math.min(window.innerHeight - 160, rect.bottom + 8) + 'px';
        pop.style.left = Math.max(12, Math.min(window.innerWidth - 320, rect.left)) + 'px';
    }

    function closeScalarEditPopover() {
        const pop = $('#sf-scalar-edit-popover');
        if (pop) {
            pop.classList.add('hidden');
        }
        sfScalarEditTarget = null;
    }

    function setScalarFeedback(message, isError) {
        const el = $('#sf-scalar-edit-feedback');
        if (!el) {
            return;
        }
        if (!message) {
            el.classList.add('hidden');
            el.textContent = '';
            return;
        }
        el.textContent = message;
        el.classList.remove('hidden');
        el.classList.toggle('sf-scalar-edit-feedback--error', !!isError);
    }

    function openScalarEditPopover(el) {
        if (!el) {
            return;
        }
        if (sfBlockEditState) {
            cancelBlockEdit();
        }
        const field = el.dataset.sfEdit || '';
        const type = el.dataset.sfType || 'text';
        if (!field) {
            return;
        }
        sfScalarEditTarget = el;
        const pop = ensureScalarEditPopover();
        const title = $('#sf-scalar-edit-popover-title');
        const input = $('#sf-scalar-edit-input');
        if (title) {
            const labelFn = SF_SCALAR_FIELD_LABELS[field];
            title.textContent = labelFn ? labelFn() : field;
        }
        if (input) {
            input.type = type === 'number' ? 'number' : 'text';
            input.step = type === 'number' ? '0.01' : '';
            input.value = el.dataset.sfValue ?? el.textContent.trim();
            if (field === 'sku' && input.value === '—') {
                input.value = '';
            }
        }
        setScalarFeedback('');
        pop.classList.remove('hidden');
        positionScalarPopover(el);
        input?.focus();
        input?.select();
    }

    function syncDrawerField(field, value) {
        if (field === 'name') {
            const el = $('#sf-drawer-name');
            if (el) {
                el.value = value;
            }
        } else if (field === 'price') {
            const el = $('#sf-drawer-price');
            if (el) {
                el.value = value;
            }
        } else if (field === 'special_price') {
            const el = $('#sf-drawer-special-price');
            if (el) {
                el.value = value;
            }
        }
    }

    function applyScalarDisplay(el, field, rawValue) {
        el.dataset.sfValue = rawValue ?? '';
        if (field === 'name') {
            el.textContent = rawValue;
            document.querySelectorAll('[data-sf-edit="name"]').forEach((node) => {
                if (node !== el) {
                    node.textContent = rawValue;
                    node.dataset.sfValue = rawValue;
                }
            });
            const drawerName = $('#sf-drawer-name');
            if (drawerName) {
                drawerName.value = rawValue;
            }
            return;
        }
        if (field === 'sku') {
            el.textContent = rawValue || '—';
            return;
        }
        if (field === 'price' || field === 'special_price') {
            el.textContent = formatStorefrontPrice(rawValue);
            if (field === 'price' || field === 'special_price') {
                const priceBlock = document.getElementById('price-block');
                if (priceBlock) {
                    if (field === 'price') {
                        priceBlock.dataset.price = rawValue;
                    } else {
                        priceBlock.dataset.specialPrice = rawValue;
                    }
                }
            }
            return;
        }
        el.textContent = rawValue;
    }

    function checkSkuAvailable(sku) {
        if (!cfg.urls.checkSku) {
            return Promise.resolve(true);
        }
        let url = cfg.urls.checkSku + '?sku=' + encodeURIComponent(sku);
        if (cfg.productId) {
            url += '&exclude_product_id=' + encodeURIComponent(cfg.productId);
        }
        return fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then((r) => r.json())
            .then((data) => !!data.available);
    }

    function saveScalarEdit() {
        if (!sfScalarEditTarget) {
            return;
        }
        const el = sfScalarEditTarget;
        const field = el.dataset.sfEdit || '';
        const input = $('#sf-scalar-edit-input');
        const saveBtn = $('#sf-scalar-edit-save');
        if (!field || !input) {
            return;
        }
        let value = input.value.trim();
        if (field === 'sku' && value === '') {
            setScalarFeedback(i18n.error || 'SKU required', true);
            return;
        }
        if (field === 'price' || field === 'special_price') {
            const num = parseFloat(value);
            if (Number.isNaN(num) || num < 0) {
                setScalarFeedback(i18n.error || 'Invalid price', true);
                return;
            }
            value = num;
        }

        const payload = {};
        payload[field] = field === 'special_price' && value === '' ? null : value;

        const runSave = () => {
            if (saveBtn) {
                saveBtn.disabled = true;
            }
            return quickUpdate(payload)
                .then(() => {
                    const stored = field === 'special_price' && value === null ? '' : String(value);
                    applyScalarDisplay(el, field, stored);
                    syncDrawerField(field, stored);
                    if (field === 'price' || field === 'special_price') {
                        location.reload();
                        return;
                    }
                    toast(i18n.saved || 'Saved');
                    closeScalarEditPopover();
                })
                .catch((err) => setScalarFeedback(err.message || i18n.error, true))
                .finally(() => {
                    if (saveBtn) {
                        saveBtn.disabled = false;
                    }
                });
        };

        if (field === 'sku') {
            checkSkuAvailable(value).then((ok) => {
                if (!ok) {
                    setScalarFeedback(i18n.skuTaken || 'SKU is taken', true);
                    return;
                }
                runSave();
            });
            return;
        }
        runSave();
    }

    function initScalarFieldEdit() {
        if (!cfg.features?.fastScalarEdit) {
            return;
        }
        document.body.classList.add('sf-fast-edit-active');
        document.querySelectorAll('[data-sf-edit]').forEach((el) => {
            el.classList.add('sf-editable-scalar');
        });
        document.body.addEventListener(
            'dblclick',
            (e) => {
                const el = e.target.closest('[data-sf-edit]');
                if (!el || el.closest('#sf-product-drawer') || el.closest('.note-editor') || el.closest('.sf-editable-block')) {
                    return;
                }
                if (e.target.closest('a,button,video,iframe,input,select,textarea')) {
                    return;
                }
                e.preventDefault();
                e.stopPropagation();
                if (sfBlockEditState) {
                    cancelBlockEdit();
                }
                openScalarEditPopover(el);
            },
            true
        );
    }

    function showInlineEditHint() {
        if (!cfg.features?.fastBlockEdit && !cfg.features?.fastScalarEdit) {
            return;
        }
        setTimeout(() => toast(i18n.inlineEditHint || i18n.contentBlockEditHint || 'Double-click to edit', false), 600);
    }

    function bindAiPreviewEvents() {
        document.querySelector('#sf-ai-preview-close')?.addEventListener('click', closeAiPreview);
        document.querySelector('#sf-ai-preview-discard')?.addEventListener('click', closeAiPreview);
        document.querySelector('#sf-ai-preview-apply')?.addEventListener('click', () => {
            if (!pendingAiContent) {
                return;
            }
            applyAiContent(pendingAiContent);
            closeAiPreview();
            showTab('content');
        });
        document.querySelector('#sf-ai-preview-apply-save')?.addEventListener('click', function () {
            if (!pendingAiContent) {
                return;
            }
            const data = pendingAiContent;
            this.disabled = true;
            applyAiContent(data, { silent: true });
            saveContentAndSeoFromAi(data)
                .then(() => {
                    toast(i18n.saved || 'Saved');
                    closeAiPreview();
                    location.reload();
                })
                .catch((err) => toast(err.message || i18n.error, true))
                .finally(() => {
                    this.disabled = false;
                });
        });
    }

    function confirmDeleteProduct() {
        const expectedSku = (cfg.general && cfg.general.sku) ? String(cfg.general.sku) : '';
        if (!cfg.urls.destroy) {
            return Promise.resolve(false);
        }
        if (typeof Swal === 'undefined') {
            const typed = window.prompt(i18n.productDeleteText || 'Type SKU to confirm', '');
            if (typed === null) {
                return Promise.resolve(false);
            }
            return Promise.resolve(typed.trim());
        }
        return Swal.fire({
            title: i18n.productDeleteTitle || 'Delete product?',
            text: i18n.productDeleteText || 'Type SKU to confirm deletion.',
            input: 'text',
            inputPlaceholder: i18n.productDeletePlaceholder || 'SKU',
            showCancelButton: true,
            confirmButtonText: i18n.productDeleteConfirm || 'Yes, delete',
            cancelButtonText: i18n.productDeleteCancel || 'Cancel',
            confirmButtonColor: '#dc2626',
            inputValidator: (value) => {
                if (!value || !value.trim()) {
                    return i18n.productDeletePlaceholder || 'SKU required';
                }
                return null;
            },
        }).then((result) => {
            if (!result.isConfirmed) {
                return false;
            }
            const typed = (result.value || '').trim();
            if (expectedSku && typed.toLowerCase() !== expectedSku.toLowerCase()) {
                toast(i18n.productDeleteSkuMismatch || 'SKU mismatch', true);
                return false;
            }
            return typed;
        });
    }

    function deleteProduct() {
        return confirmDeleteProduct().then((confirmSku) => {
            if (confirmSku === false) {
                return;
            }
            return apiJson(cfg.urls.destroy, 'DELETE', { confirm_sku: confirmSku }).then((res) => {
                toast(res.message || i18n.productDeleted || 'Deleted');
                const target = res.redirect || cfg.redirectAfterDelete || '/';
                window.setTimeout(() => {
                    window.location.href = target;
                }, 600);
            });
        });
    }

    function bindEvents() {
        $('#sf-product-drawer-btn')?.addEventListener('click', openDrawer);
        $('#sf-product-drawer-close')?.addEventListener('click', closeDrawer);
        $('#sf-product-drawer-overlay')?.addEventListener('click', closeDrawer);
        $('#sf-drawer-meta-title')?.addEventListener('input', updateSeoCounts);
        $('#sf-drawer-meta-description')?.addEventListener('input', updateSeoCounts);
        const drawerRoot = productDrawer();
        drawerRoot?.querySelectorAll('.sf-drawer-tab').forEach((t) => {
            t.addEventListener('click', () => showTab(t.dataset.tab));
        });
        drawerRoot?.querySelectorAll('.sf-accordion').forEach((acc) => {
            acc.querySelector('.sf-accordion-btn')?.addEventListener('click', () => acc.classList.toggle('open'));
        });

        $('#sf-drawer-save-general')?.addEventListener('click', function () {
            const btn = this;
            const newSlug = normalizeSlugInput($('#sf-drawer-slug')?.value);
            if (newSlug && isSlugChanged() && productSlugLastAvailable === false) {
                toast(i18n.slugTaken || 'Slug is taken.', true);
                $('#sf-drawer-slug')?.focus();
                return;
            }
            const slugWasChanged = isSlugChanged();
            btn.disabled = true;
            const runSave = (createRedirect) =>
                saveGeneralTab(createRedirect)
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

        $('#sf-drawer-save-content')?.addEventListener('click', function () {
            this.disabled = true;
            ensureContentEditorsReady();
            const payload = collectContentPayload();
            saveContentPayload(payload)
                .then(() => {
                    toast(i18n.saved || 'Saved');
                    location.reload();
                })
                .catch((err) => toast(err.message, true))
                .finally(() => {
                    this.disabled = false;
                });
        });

        $('#sf-drawer-save-seo')?.addEventListener('click', function () {
            this.disabled = true;
            quickUpdate({
                meta_title: $('#sf-drawer-meta-title')?.value,
                meta_description: $('#sf-drawer-meta-description')?.value,
            })
                .then(() => toast(i18n.seoSaved || 'SEO saved'))
                .catch((err) => toast(err.message, true))
                .finally(() => {
                    this.disabled = false;
                });
        });

        $('#sf-drawer-change-image')?.addEventListener('click', openMediaPicker);
        $('#sf-drawer-generate-ai')?.addEventListener('click', generateAiDescription);

        $('#sf-drawer-delete-product')?.addEventListener('click', function () {
            const btn = this;
            btn.disabled = true;
            deleteProduct()
                .catch((err) => toast(err.message || i18n.productDeleteFailed || i18n.error, true))
                .finally(() => {
                    btn.disabled = false;
                });
        });

        $('#sf-image-seo-highlight')?.addEventListener('change', () => {
            applyImageSeoHighlights(imageSeoAuditData);
        });
        $('#sf-drawer-save-image-seo')?.addEventListener('click', function () {
            this.disabled = true;
            saveImageSeo()
                .then(() => {
                    toast(i18n.imageSeoSaved || 'Saved');
                    location.reload();
                })
                .catch((err) => toast(err.message || i18n.error, true))
                .finally(() => {
                    this.disabled = false;
                });
        });
        $('#sf-image-seo-popover-close')?.addEventListener('click', closeImageSeoPopover);
        $('#sf-image-seo-popover-cancel')?.addEventListener('click', closeImageSeoPopover);
        $('#sf-image-seo-popover-save')?.addEventListener('click', saveImageSeoFromPopover);
        $('#sf-image-seo-popover-suggest')?.addEventListener('click', function () {
            const altEl = $('#sf-image-seo-popover-alt');
            if (altEl && this.dataset.suggest) {
                altEl.value = this.dataset.suggest;
            }
        });
        $('#sf-image-seo-popover-ai')?.addEventListener('click', function () {
            runImageSeoAiSuggest(this);
        });

        initSlugCheck();
        initAiPromptUI();
        initInlineImageSeo();
        initFastBlockEdit();
        initScalarFieldEdit();
        initInlineProductCategories();
        bindAiPreviewEvents();
        showInlineEditHint();

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.js-sf-product-card-edit');
            if (!btn) {
                return;
            }
            e.preventDefault();
            e.stopPropagation();
            const productId = btn.getAttribute('data-product-id');
            if (productId) {
                openProductEditor(productId, btn);
            }
        });
    }

    bindEvents();
    window.sfOpenMediaPicker = openMediaPicker;
})();
