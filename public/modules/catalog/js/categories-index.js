/**
 * Catalog Module - Categories Index
 * ==================================
 * jsTree category hierarchy, CRUD, drag-drop, Summernote editors,
 * slug validation, image upload, products-in-category management.
 *
 * Requires: jQuery, jstree, Sortable (draggable), Summernote, SweetAlert2 (Swal)
 *
 * Config: #categories-index-config script (JSON) or data-config on #categories-resizable or window.__CATEGORIES_INDEX_CONFIG__
 *
 * @module categories-index
 */

(function() {
    'use strict';

    var csrfEl = document.querySelector('meta[name="csrf-token"]');
    var csrf = csrfEl ? csrfEl.content : '';

    function init() {
        var cfg = {};
        try {
            var scriptEl = document.getElementById('categories-index-config');
            if (scriptEl && scriptEl.textContent) {
                cfg = JSON.parse(scriptEl.textContent);
            } else {
                var el = document.getElementById('categories-resizable');
                if (el && el.getAttribute('data-config')) {
                    cfg = JSON.parse(atob(el.getAttribute('data-config')));
                }
            }
        } catch (e) {}
        cfg = cfg || window.__CATEGORIES_INDEX_CONFIG__ || {};
        var urls = cfg.urls || {};
        var treeUrl = urls.tree || '';
        var storeUrl = urls.store || '';
        var categoriesBaseUrl = urls.categoriesBase || '';
        var checkSlugUrl = urls.checkSlug || '';
        var suggestSlugUrl = urls.suggestSlug || '';
        var mediaUploadUrl = urls.mediaUpload || '';
        var mediaFolders = cfg.mediaFolders || {};
        var categoryHeroFolderId = mediaFolders.hero || null;
        var categoryGalleryFolderId = mediaFolders.gallery || null;
        var categoryImageFolderId = mediaFolders.image || null;
        var categoryOgFolderId = mediaFolders.og || null;
        var productsSearchUrl = urls.productsSearch || '';
        var attributesSearchUrl = urls.attributesSearch || '';
        var exportTreeUrl = urls.exportTree || '';
        var importTreeUrl = urls.importTree || '';
        var importCsvPreviewUrl = urls.importCsvPreview || '';
        var importCsvUrl = urls.importCsv || '';
        var duplicateWithOptionsUrl = urls.duplicateWithOptions || '';
        var restoreUrl = urls.restore || '';
        var revisionsUrl = urls.revisions || '';
        var revertUrl = urls.revert || '';
        var redirectsUrl = urls.redirects || '';
        var storefrontUrlTemplate = urls.storefrontUrl || '';
        var defaultCategoryId = cfg.defaultCategoryId != null ? cfg.defaultCategoryId : null;
        var locale = cfg.locale || 'en';
        var t = cfg.t || {};
    /* --- Tree resizer: localStorage-persisted width --- */
    (function initTreeResizer() {
        var treeWrap = document.getElementById('category-tree-wrapper');
        var resizer = document.getElementById('category-tree-resizer');
        var storageKey = 'catalog_category_tree_width';
        var minW = 320, maxW = 800;

        function setTreeWidth(w) {
            if (!treeWrap) return;
            w = Math.max(minW, Math.min(maxW, w));
            treeWrap.style.width = w + 'px';
            treeWrap.style.flexBasis = w + 'px';
            treeWrap.style.minWidth = w + 'px';
            treeWrap.style.maxWidth = w + 'px';
            try { localStorage.setItem(storageKey, String(w)); } catch (e) {}
        }

        if (treeWrap && resizer && window.innerWidth >= 992) {
            var saved = localStorage.getItem(storageKey);
            setTreeWidth(saved ? parseInt(saved, 10) : 420);

            resizer.addEventListener('mousedown', function(e) {
                e.preventDefault();
                var startX = e.clientX, startW = treeWrap.offsetWidth;
                function onMove(ev) {
                    setTreeWidth(startW + (ev.clientX - startX));
                }
                function onUp() {
                    document.removeEventListener('mousemove', onMove);
                    document.removeEventListener('mouseup', onUp);
                    document.body.style.cursor = '';
                    document.body.style.userSelect = '';
                }
                document.body.style.cursor = 'col-resize';
                document.body.style.userSelect = 'none';
                document.addEventListener('mousemove', onMove);
                document.addEventListener('mouseup', onUp);
            });
        }
    })();

    /* --- Main category logic --- */
    var selectedNodeId = null;
    var currentPreviewUrl = null;
    var categoryForm = document.getElementById('category-form');
    var noSelected = document.getElementById('no-category-selected');
    var contentWrapper = document.getElementById('category-content-wrapper');
    var contentOverlay = document.getElementById('category-content-overlay');
    var dndStorageKey = 'catalog_category_dnd_enabled';
    var categoryClipboard = null;

    function getStoreId() {
        var el = document.getElementById('scope-store');
        return el && el.value ? el.value : '';
    }

    function getStoreIdForSlugCheck() {
        var id = getStoreId();
        if (id) return id;
        var sel = document.getElementById('scope-store');
        if (sel && sel.options.length > 1) return sel.options[1].value || '';
        return '';
    }

    function setContentLoading(loading, message) {
        if (!contentWrapper || !contentOverlay) return;
        var msgEl = document.getElementById('category-content-overlay-msg');
        if (loading) {
            contentWrapper.classList.add('content-loading');
            contentOverlay.classList.add('loading');
            contentOverlay.setAttribute('aria-hidden', 'false');
            if (msgEl) msgEl.textContent = message || (t.loading || 'Loading...');
        } else {
            contentWrapper.classList.remove('content-loading');
            contentOverlay.classList.remove('loading');
            contentOverlay.setAttribute('aria-hidden', 'true');
            if (msgEl) msgEl.textContent = '';
        }
    }

    function showForm(show) {
        if (categoryForm) categoryForm.classList.toggle('d-none', !show);
        if (noSelected) noSelected.classList.toggle('d-none', show);
        if (!show) {
            currentPreviewUrl = null;
            var btnPreview = document.getElementById('btn-preview-category');
            if (btnPreview) btnPreview.disabled = true;
        }
    }

    function updateStoreScopeFields() {
        document.querySelectorAll('.store-scope-dependent').forEach(function(el) {
            el.classList.remove('scope-disabled');
        });
        var hint = document.getElementById('store-scope-hint');
        if (hint) hint.classList.toggle('d-none', true);
    }

    /* --- Slugify (uses CatalogUtils) --- */
    function slugify(s) {
        return (typeof CatalogUtils !== 'undefined' && CatalogUtils.slugify) ? CatalogUtils.slugify(s, 'category') : String(s || '').toLowerCase().replace(/\s+/g, '-').replace(/[^\w\-]+/g, '').replace(/^-+|-+$/g, '') || 'category';
    }

    var slugManuallyEdited = false;
    var slugAlreadySaved = false;
    var originalSlug = null;
    var slugCheckTimeout = null;
    var slugCheckInFlight = null;
    var slugLastAvailable = null;

    function clearSlugFeedback() {
        var inp = document.getElementById('slug');
        var fb = document.getElementById('slug-feedback');
        if (inp) inp.classList.remove('is-invalid', 'is-valid');
        if (fb) { fb.classList.add('d-none'); fb.textContent = ''; }
        slugLastAvailable = null;
    }

    function checkSlugAvailability() {
        var slugInp = document.getElementById('slug');
        var storeId = getStoreIdForSlugCheck();
        var slug = slugInp && slugInp.value ? slugInp.value.trim() : '';
        var fb = document.getElementById('slug-feedback');
        if (!slug) { clearSlugFeedback(); slugLastAvailable = null; return; }
        if (!storeId) { clearSlugFeedback(); slugLastAvailable = null; return; }
        if (slugCheckInFlight) slugCheckInFlight.abort();
        slugCheckInFlight = new AbortController();
        var excludeId = document.getElementById('category-id').value || '';
        var url = checkSlugUrl + '?slug=' + encodeURIComponent(slug) + '&store_id=' + encodeURIComponent(storeId);
        if (excludeId) url += '&exclude_category_id=' + encodeURIComponent(excludeId);
        fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            signal: slugCheckInFlight.signal
        })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                slugCheckInFlight = null;
                if (fb && slugInp) {
                    slugLastAvailable = !!data.available;
                    if (data.available) {
                        slugInp.classList.remove('is-invalid');
                        slugInp.classList.add('is-valid');
                        fb.className = 'valid-feedback';
                        fb.textContent = t.slugAvailable || 'Available';
                        fb.classList.remove('d-none');
                    } else {
                        slugInp.classList.remove('is-valid');
                        slugInp.classList.add('is-invalid');
                        fb.className = 'invalid-feedback';
                        fb.textContent = t.slugTaken || 'Taken';
                        fb.classList.remove('d-none');
                    }
                }
            })
            .catch(function(err) {
                slugCheckInFlight = null;
                if (err.name !== 'AbortError') { clearSlugFeedback(); slugLastAvailable = null; }
            });
    }

    function debouncedSlugCheck() {
        if (slugCheckTimeout) clearTimeout(slugCheckTimeout);
        slugCheckTimeout = setTimeout(checkSlugAvailability, (typeof CatalogUtils !== 'undefined' && CatalogUtils.DEBOUNCE_SLUG) ? CatalogUtils.DEBOUNCE_SLUG : 500);
    }

    /* --- Summernote init & data --- */
    var descAboveEditor = null;
    var descBelowEditor = null;
    var descMediaPickerBound = false;

    function isDescAboveRawMode() { return document.getElementById('desc_above_raw_mode') && document.getElementById('desc_above_raw_mode').checked; }
    function isDescBelowRawMode() { return document.getElementById('desc_below_raw_mode') && document.getElementById('desc_below_raw_mode').checked; }

    function initDescriptionEditors() {
        if (typeof $ === 'undefined' || !$.fn.summernote) return;
        var $above = $('#description_above');
        var $below = $('#description_below');
        if (!$above.length || !$below.length) return;
        var toolbar = [
            ['style', ['style', 'bold', 'italic', 'underline', 'clear']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['insert', ['link', 'picture']],
            ['view', ['codeview']]
        ];
        function toRelativeMediaUrl(url) {
            if (!url || typeof url !== 'string') return url;
            try {
                var parsed = new URL(url, window.location.origin);
                var idx = parsed.pathname.indexOf('/storage/');
                if (idx !== -1) return parsed.pathname.slice(idx);
            } catch (e) { /* ignore */ }
            var match = url.match(/\/storage\/[^\s"'?#]*/);
            return match ? match[0] : url;
        }
        var uploadImg = function($editor, files) {
            if (!files || !files[0]) return;
            var fd = new FormData();
            fd.append('file', files[0]);
            fd.append('_token', csrf);
            if (categoryGalleryFolderId) fd.append('folder_id', categoryGalleryFolderId);
            fetch(mediaUploadUrl, {
                method: 'POST',
                body: fd,
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
            })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success && data.media) {
                        var imgUrl = toRelativeMediaUrl(data.media.relative_url || data.media.url);
                        if (imgUrl) $editor.summernote('insertImage', imgUrl);
                    }
                })
                .catch(function() {});
        };
        /* Paste: preserve HTML structure (reduce auto <p>/<br> wrapping) */
        function makeOnPaste($editor) {
            return function(e) {
                var clipboardData = (e.originalEvent && e.originalEvent.clipboardData) || (e.clipboardData) || window.clipboardData;
                if (!clipboardData) return;
                var html = clipboardData.getData('text/html');
                if (html && html.trim()) {
                    e.preventDefault();
                    var div = document.createElement('div');
                    div.innerHTML = html;
                    [].slice.call(div.querySelectorAll('*')).forEach(function(el) {
                        el.removeAttribute('style');
                    });
                    try {
                        document.execCommand('insertHtml', false, div.innerHTML);
                    } catch (err) {
                        $editor.summernote('pasteHTML', div.innerHTML);
                    }
                }
            };
        }
        if (!isDescAboveRawMode() && !$above.data('summernote')) {
            $above.summernote({
                height: 200,
                toolbar: toolbar,
                callbacks: {
                    onImageUpload: function(files) { uploadImg($above, files); },
                    onPaste: makeOnPaste($above)
                }
            });
            descAboveEditor = true;
        }
        if (!isDescBelowRawMode() && !$below.data('summernote')) {
            $below.summernote({
                height: 200,
                toolbar: toolbar,
callbacks: {
                            onImageUpload: function(files) { uploadImg($below, files); },
                            onPaste: makeOnPaste($below)
                        }
                    });
            descBelowEditor = true;
        }

        /* Insert from Media – open picker and insert image with alt, title, caption from Media module */
        if (!descMediaPickerBound && typeof MediaPicker !== 'undefined' && MediaPicker.open) {
            function escapeAttr(s) {
                if (s == null) return '';
                s = String(s);
                return s.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            }
            function escapeText(s) {
                if (s == null) return '';
                s = String(s);
                return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            }
            function openDescMediaPicker($editor) {
                MediaPicker.open({
                    uploadFolderId: categoryGalleryFolderId || undefined,
                    onSelect: function(item) {
                        if (!item || !item.url) return;
                        var url = item.url;
                        if (url && !url.startsWith('http')) {
                            url = (url.startsWith('/') ? url : '/' + url);
                            url = window.location.origin + url;
                        }
                        var alt = (item.alt != null && item.alt !== undefined) ? String(item.alt) : '';
                        var title = (item.title != null && item.title !== undefined) ? String(item.title) : '';
                        var description = (item.description != null && item.description !== '') ? String(item.description).trim() : '';
                        var imgHtml = '<img src="' + escapeAttr(url) + '" alt="' + escapeAttr(alt) + '" title="' + escapeAttr(title) + '">';
                        var html = description ? '<figure>' + imgHtml + '<figcaption>' + escapeText(description) + '</figcaption></figure>' : imgHtml;
                        $editor.summernote('pasteHTML', html);
                        /* Summernote often strips img alt/title on paste; force them on the inserted node so they persist in code() */
                        var $editable = $editor.next('.note-editor').find('.note-editable');
                        if ($editable.length) {
                            var $img = $editable.find('img').last();
                            if ($img.length) {
                                $img.attr('alt', alt);
                                $img.attr('title', title);
                            }
                        }
                    }
                });
            }
            document.getElementById('btn-desc-above-media')?.addEventListener('click', function() { openDescMediaPicker($above); });
            document.getElementById('btn-desc-below-media')?.addEventListener('click', function() { openDescMediaPicker($below); });
            descMediaPickerBound = true;
        }
        var featuredShortcode = '{{category:featured_products}}';
        var landingCtaShortcode = '{{category:landing_cta}}';
        function insertDescShortcode($editor, shortcode) {
            if (!$editor.length) return;
            if ($editor.data('summernote')) {
                $editor.summernote('pasteHTML', shortcode);
            } else {
                var el = $editor[0];
                if (el) {
                    el.value = (el.value || '') + shortcode;
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }
        }
        document.getElementById('btn-desc-above-featured')?.addEventListener('click', function() {
            insertDescShortcode($above, featuredShortcode);
        });
        document.getElementById('btn-desc-below-featured')?.addEventListener('click', function() {
            insertDescShortcode($below, featuredShortcode);
        });
        document.getElementById('btn-desc-above-landing-cta')?.addEventListener('click', function() {
            insertDescShortcode($above, landingCtaShortcode);
        });
        document.getElementById('btn-desc-below-landing-cta')?.addEventListener('click', function() {
            insertDescShortcode($below, landingCtaShortcode);
        });
        /* Raw HTML mode toggle */
        function toggleRawMode(isAbove, useRaw) {
            var $el = isAbove ? $above : $below;
            var $toolbar = isAbove ? $('.desc-above-toolbar') : $('.desc-below-toolbar');
            if (useRaw) {
                if ($el.data('summernote')) {
                    try { $el.val($el.summernote('code') || ''); } catch (e) {}
                    $el.summernote('destroy');
                }
                $toolbar.addClass('d-none');
            } else {
                $toolbar.removeClass('d-none');
                if (!$el.data('summernote')) {
                    $el.summernote({
                        height: 200,
                        toolbar: toolbar,
                        callbacks: {
                            onImageUpload: function(files) { uploadImg($el, files); },
                            onPaste: makeOnPaste($el)
                        }
                    });
                    $el.summernote('code', $el.val() || '');
                }
            }
        }
        var rawAbove = document.getElementById('desc_above_raw_mode');
        var rawBelow = document.getElementById('desc_below_raw_mode');
        if (rawAbove) {
            rawAbove.addEventListener('change', function() {
                toggleRawMode(true, rawAbove.checked);
            });
            if (rawAbove.checked) { $('.desc-above-toolbar').addClass('d-none'); }
        }
        if (rawBelow) {
            rawBelow.addEventListener('change', function() {
                toggleRawMode(false, rawBelow.checked);
            });
            if (rawBelow.checked) { $('.desc-below-toolbar').addClass('d-none'); }
        }
    }

    function setDescriptionEditorsData(above, below) {
        var $a = $('#description_above');
        var $b = $('#description_below');
        var rawAbove = isDescAboveRawMode();
        var rawBelow = isDescBelowRawMode();
        try {
            if (rawAbove) $a.val(above || '');
            else if ($a.data('summernote')) $a.summernote('code', above || '');
            else $a.val(above || '');
        } catch (e) { $a.val(above || ''); }
        try {
            if (rawBelow) $b.val(below || '');
            else if ($b.data('summernote')) $b.summernote('code', below || '');
            else $b.val(below || '');
        } catch (e) { $b.val(below || ''); }
    }

    function syncDescriptionEditorsToForm() {
        var $a = $('#description_above');
        var $b = $('#description_below');
        if ($a.length && $a.data('summernote')) $a.val($a.summernote('code') || '');
        if ($b.length && $b.data('summernote')) $b.val($b.summernote('code') || '');
    }

    var featuredSnippetCheckerInitialized = false;
    function initFeaturedSnippetLengthChecker() {
        if (featuredSnippetCheckerInitialized) return;
        var el = document.getElementById('featured_snippet_paragraph');
        if (el) {
            el.addEventListener('input', updateFeaturedSnippetLengthChecker);
            el.addEventListener('keyup', updateFeaturedSnippetLengthChecker);
            featuredSnippetCheckerInitialized = true;
        }
    }
    function updateFeaturedSnippetLengthChecker() {
        var el = document.getElementById('featured_snippet_paragraph');
        var wrap = document.getElementById('featured_snippet_length_checker');
        var wordsEl = document.getElementById('snippet_words_count');
        var charsEl = document.getElementById('snippet_chars_count');
        var statusEl = document.getElementById('snippet_length_status');
        if (!el || !wrap || !wordsEl || !charsEl || !statusEl) return;
        var text = (el.value || '').trim();
        var words = text ? text.split(/\s+/).filter(Boolean).length : 0;
        var chars = text.length;
        wordsEl.textContent = words;
        charsEl.textContent = chars;
        var msgOk = wrap.getAttribute('data-msg-ok') || 'OK for snippet (40–60 words, max 320 chars)';
        var msgMid = wrap.getAttribute('data-msg-mid') || 'Middle range for snippet';
        var msgMax = wrap.getAttribute('data-msg-max') || 'Over 320 characters';
        statusEl.className = 'fw-semibold';
        if (chars > 320) {
            statusEl.textContent = msgMax;
            statusEl.classList.add('text-danger');
        } else if (words >= 40 && words <= 60 && chars <= 320) {
            statusEl.textContent = msgOk;
            statusEl.classList.add('text-success');
        } else {
            statusEl.textContent = msgMid;
            statusEl.classList.add('text-warning');
        }
    }

    var seoProgressInitialized = false;
    function initSeoProgressBars() {
        if (seoProgressInitialized) return;
        var limits = { metaTitle: { optimal: 60, max: 70 }, metaDescription: { optimal: 160, max: 320 } };
        function updateBar(input, barWrap, lim) {
            if (!input || !barWrap) return;
            var len = (input.value || '').length;
            var pct = Math.min(100, (len / lim.max) * 100);
            var fill = barWrap.querySelector('.seo-progress-fill');
            var label = barWrap.querySelector('.seo-progress-label');
            if (fill) fill.style.width = pct + '%';
            if (label) label.textContent = len + ' / ' + lim.max;
            barWrap.classList.remove('seo-optimal', 'seo-warning', 'seo-over');
            if (len <= lim.optimal) barWrap.classList.add('seo-optimal');
            else if (len <= lim.max) barWrap.classList.add('seo-warning');
            else barWrap.classList.add('seo-over');
        }
        function attach(inputId, barId, lim) {
            var input = document.getElementById(inputId);
            var barWrap = document.getElementById(barId);
            if (!input || !barWrap) return;
            var update = function() { updateBar(input, barWrap, lim); };
            input.addEventListener('input', update);
            input.addEventListener('keyup', update);
            update();
        }
        attach('meta_title', 'meta_title_seo_bar', limits.metaTitle);
        attach('meta_description', 'meta_description_seo_bar', limits.metaDescription);
        seoProgressInitialized = true;
    }

    var SERP_LIMITS = { desktop: { title: 60, desc: 155 }, mobile: { title: 50, desc: 120 } };
    function truncateForSerp(str, max) {
        if (!str || str === '—') return str;
        str = String(str);
        if (str.length <= max) return str;
        return str.substring(0, max - 3).trim() + '...';
    }
    function updateSeoPreview() {
        var titleEl = document.getElementById('meta_title');
        var descEl = document.getElementById('meta_description');
        var slugEl = document.getElementById('slug');
        var title = (titleEl && titleEl.value) || (document.getElementById('name') && document.getElementById('name').value) || '—';
        var desc = (descEl && descEl.value) || '—';
        var slug = (slugEl && slugEl.value) || '';
        var baseUrl = (storefrontUrlTemplate || '').replace('__PATH__', slug || 'category');
        var urlDisplay = baseUrl || '—';
        ['desktop', 'mobile'].forEach(function(device) {
            var lim = SERP_LIMITS[device];
            var titleOut = document.getElementById('seo-preview-title-' + device);
            var descOut = document.getElementById('seo-preview-desc-' + device);
            var urlOut = document.getElementById('seo-preview-url-' + device);
            if (titleOut) titleOut.textContent = truncateForSerp(title, lim.title);
            if (descOut) descOut.textContent = truncateForSerp(desc, lim.desc);
            if (urlOut) urlOut.textContent = urlDisplay;
        });
    }
    function initSeoPreviewDeviceToggle() {
        document.querySelectorAll('input[name="seo-preview-device"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                var desktop = document.getElementById('seo-serp-desktop');
                var mobile = document.getElementById('seo-serp-mobile');
                if (this.value === 'desktop') {
                    if (desktop) desktop.classList.remove('d-none');
                    if (mobile) mobile.classList.add('d-none');
                } else {
                    if (desktop) desktop.classList.add('d-none');
                    if (mobile) mobile.classList.remove('d-none');
                }
            });
        });
    }

    function initSeoPreviewListeners() {
        ['meta_title', 'meta_description', 'slug', 'name'].forEach(function(id) {
            var el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', updateSeoPreview);
                el.addEventListener('change', updateSeoPreview);
            }
        });
    }

    function renderProductsSkeleton() {
        var tbody = document.getElementById('products-tbody');
        var empty = document.getElementById('products-empty');
        if (!tbody) return;
        tbody.classList.add('skeleton-loading');
        tbody.innerHTML = '';
        for (var i = 0; i < 5; i++) {
            var tr = document.createElement('tr');
            tr.className = 'category-skeleton-row';
            tr.innerHTML = '<td><span class="category-skeleton-cell d-inline-block" style="width:24px;height:24px"></span></td>' +
                '<td><span class="category-skeleton-cell d-inline-block" style="width:60%;height:18px"></span></td>' +
                '<td><span class="category-skeleton-cell d-inline-block" style="width:80px;height:18px"></span></td>' +
                '<td><span class="category-skeleton-cell d-inline-block" style="width:50px;height:18px"></span></td>' +
                '<td><span class="category-skeleton-cell d-inline-block" style="width:60px;height:18px"></span></td>' +
                '<td><span class="category-skeleton-cell d-inline-block" style="width:40px;height:18px"></span></td>' +
                '<td></td>';
            tbody.appendChild(tr);
        }
        if (empty) empty.classList.add('d-none');
    }

    /* --- Load category (AJAX) --- */
    function loadCategory(id) {
        setContentLoading(true);
        renderProductsSkeleton();
        var storeId = getStoreId();
        var url = categoriesBaseUrl + '/' + id + (storeId ? '?store_id=' + storeId : '');
        fetch(url)
            .then(function(r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function(data) {
                document.getElementById('category-id').value = data.id;
                document.getElementById('form-parent-id').value =
                    (data.parent_id != null && data.parent_id !== '') ? data.parent_id : '';
                document.getElementById('form-method').value = 'PUT';
                document.getElementById('name').value = data.name;

                var bc = document.getElementById('category-breadcrumb');
                var ol = bc && document.getElementById('category-breadcrumb-nav');
                if (ol && data.breadcrumb && data.breadcrumb.length) {
                    var tplLink = document.getElementById('breadcrumb-item-link-tpl');
                    var tplSpan = document.getElementById('breadcrumb-item-span-tpl');
                    ol.innerHTML = '';
                    data.breadcrumb.forEach(function(item, i) {
                        var isLast = i === data.breadcrumb.length - 1;
                        var li;
                        if (isLast && tplSpan) {
                            li = document.importNode(tplSpan.content, true).querySelector('li');
                            var span = li.querySelector('span');
                            if (span) { span.textContent = item.name || ''; span.title = item.name || ''; }
                        } else if (!isLast && tplLink) {
                            li = document.importNode(tplLink.content, true).querySelector('li');
                            var a = li.querySelector('a');
                            if (a) { a.dataset.catId = item.id; a.textContent = item.name || ''; a.title = item.name || ''; }
                        } else {
                            li = document.createElement('li');
                            li.className = 'breadcrumb-item' + (isLast ? ' active' : '');
                            var node = isLast ? document.createElement('span') : document.createElement('a');
                            node.textContent = item.name || '';
                            node.setAttribute('data-bs-toggle', 'tooltip');
                            node.title = item.name || '';
                            if (!isLast) { node.href = '#'; node.dataset.catId = item.id; }
                            li.appendChild(node);
                        }
                        ol.appendChild(li);
                    });
                    bc.classList.remove('d-none');
                    ol.querySelectorAll('a[data-cat-id]').forEach(function(a) {
                        a.addEventListener('click', function(e) {
                            e.preventDefault();
                            var cid = this.dataset.catId;
                            if (cid) {
                                selectedNodeId = String(cid);
                                if (typeof $ !== 'undefined' && $('#category-tree').length) {
                                    $('#category-tree').jstree('select_node', selectedNodeId);
                                }
                                loadCategory(selectedNodeId);
                            }
                        });
                    });
                    if (typeof $ !== 'undefined' && $.fn && $.fn.tooltip) {
                        ol.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function(el) {
                            try { $(el).tooltip('dispose'); } catch (e) {}
                            $(el).tooltip();
                        });
                    }
                } else {
                    if (bc) bc.classList.add('d-none');
                }

                var rootStoresInfo = document.getElementById('category-root-stores-info');
                var rootNameEl = document.getElementById('category-root-name');
                var storesListEl = document.getElementById('category-stores-list');
                if (rootStoresInfo && rootNameEl && storesListEl) {
                    var root = data.root_category;
                    var stores = data.stores_in_tree || [];
                    if (root && root.name) {
                        rootNameEl.textContent = root.name;
                        storesListEl.textContent = stores.length ? stores.map(function(s) { return s.name || ''; }).filter(Boolean).join(', ') : '—';
                        rootStoresInfo.classList.remove('d-none');
                    } else {
                        rootStoresInfo.classList.add('d-none');
                    }
                }

                document.getElementById('slug').value = data.slug || '';
                originalSlug = (data.slug && String(data.slug).trim()) || null;
                slugManuallyEdited = false;
                slugAlreadySaved = !!(data.slug && String(data.slug).trim());
                clearSlugFeedback();
                currentPreviewUrl = data.preview_url || null;
                var btnPreview = document.getElementById('btn-preview-category');
                if (btnPreview) {
                    btnPreview.disabled = !currentPreviewUrl;
                }

                document.getElementById('enabled').checked = data.enabled;
                document.getElementById('include_in_menu').checked = data.include_in_menu;
                var descAbove = (typeof data.description_above === 'string' ? data.description_above : (data.description_above && data.description_above[locale])) || '';
                var descBelow = (typeof data.description_below === 'string' ? data.description_below : (data.description_below && data.description_below[locale])) || '';
                setDescriptionEditorsData(descAbove, descBelow);
                var h1El = document.getElementById('h1_override');
                if (h1El) h1El.value = data.h1_override || '';
                var snippetEl = document.getElementById('featured_snippet_paragraph');
                if (snippetEl) { snippetEl.value = data.featured_snippet_paragraph || ''; updateFeaturedSnippetLengthChecker(); }
                document.getElementById('display_mode').value = data.display_mode || 'products_and_page';
                document.getElementById('sort_by').value = data.sort_by || 'position';
                document.getElementById('meta_title').value = (typeof data.meta_title === 'string' ? data.meta_title : (data.meta_title && data.meta_title[locale])) || '';
                document.getElementById('meta_description').value = (typeof data.meta_description === 'string' ? data.meta_description : (data.meta_description && data.meta_description[locale])) || '';

                updateCategoryImageUI(data.image_url || null);
                document.getElementById('image-media-id').value = data.image_media_id || '';
                document.getElementById('remove-image').value = '0';
                document.getElementById('btn-delete-category').style.display = data.is_default ? 'none' : 'inline-block';

                loadProductsPage(data.id, 1, true);
                loadRevisions(data.id);
                loadRedirects(data.id);
                renderCustomFields(data.custom_attributes || {});
                renderFaqItems(data.faq_items || []);
                updateStoreScopeFields();
                showForm(true);
                initDescriptionEditors();
                initFeaturedSnippetLengthChecker();
                initSeoProgressBars();
                initSeoPreviewListeners();
                initSeoPreviewDeviceToggle();
                var metaRobotsEl = document.getElementById('meta_robots');
                if (metaRobotsEl) metaRobotsEl.value = data.meta_robots || '';
                var ogImgEl = document.getElementById('og_image_override');
                if (ogImgEl) ogImgEl.value = data.og_image_override || '';
                var ogMediaEl = document.getElementById('og-image-media-id');
                if (ogMediaEl) ogMediaEl.value = data.og_image_media_id || '';
                updateOgImageUI(data.og_image_url || data.og_image_override || null);
                var canonEl = document.getElementById('canonical_override');
                if (canonEl) canonEl.value = data.canonical_override || '';
                var sitemapEl = document.getElementById('include_in_sitemap');
                if (sitemapEl) sitemapEl.checked = data.include_in_sitemap !== false;
                var layoutEl = document.getElementById('layout');
                if (layoutEl) layoutEl.value = data.layout || 'default';
                var subcatDisplayEl = document.getElementById('subcategory_display');
                if (subcatDisplayEl) subcatDisplayEl.value = data.subcategory_display || 'grid';
                var subcatColsEl = document.getElementById('subcategory_columns');
                if (subcatColsEl) subcatColsEl.value = String(data.subcategory_columns || 3);
                var showSubcatsAboveEl = document.getElementById('show_subcategories_above_products');
                if (showSubcatsAboveEl) showSubcatsAboveEl.checked = data.show_subcategories_above_products !== false;
                var subcatsHeadingEl = document.getElementById('subcategories_above_heading');
                if (subcatsHeadingEl) subcatsHeadingEl.value = data.subcategories_above_heading != null ? String(data.subcategories_above_heading) : '';
                var productColsEl = document.getElementById('product_columns');
                if (productColsEl) productColsEl.value = data.product_columns != null ? String(data.product_columns) : '';
                var featuredHeadingEl = document.getElementById('featured_products_heading');
                if (featuredHeadingEl) featuredHeadingEl.value = data.featured_products_heading != null ? String(data.featured_products_heading) : '';
                var featuredColsEl = document.getElementById('featured_products_columns');
                if (featuredColsEl) featuredColsEl.value = data.featured_products_columns != null ? String(data.featured_products_columns) : '';
                var perPageEl = document.getElementById('per_page');
                if (perPageEl) perPageEl.value = data.per_page != null ? String(data.per_page) : '';
                var isAnchorEl = document.getElementById('is_anchor');
                if (isAnchorEl) isAnchorEl.checked = data.is_anchor !== false;
                var includeBrandEl = document.getElementById('include_brand_in_filters');
                if (includeBrandEl) includeBrandEl.checked = data.include_brand_in_filters === true;
                var filterShowCountsEl = document.getElementById('filter_show_counts');
                if (filterShowCountsEl) filterShowCountsEl.checked = data.filter_show_counts !== false;
                var showFilterSidebarEl = document.getElementById('show_filter_sidebar');
                if (showFilterSidebarEl) showFilterSidebarEl.checked = data.show_filter_sidebar !== false;
                var landingCtaUrlEl = document.getElementById('landing_cta_url');
                if (landingCtaUrlEl) landingCtaUrlEl.value = data.landing_cta_url || '';
                var landingCtaLabelEl = document.getElementById('landing_cta_label');
                if (landingCtaLabelEl) landingCtaLabelEl.value = data.landing_cta_label || '';
                var heroMediaEl = document.getElementById('hero-media-id');
                if (heroMediaEl) heroMediaEl.value = data.hero_media_id || '';
                updateHeroImageUI(data.hero_image_url || data.hero_image_url_external || null);
                var heroImageUrlEl = document.getElementById('hero-image-url');
                if (heroImageUrlEl) heroImageUrlEl.value = data.hero_image_url_external || '';
                var heroLinkEl = document.getElementById('hero_link_url');
                if (heroLinkEl) heroLinkEl.value = data.hero_link_url || '';
                var galleryEl = document.getElementById('gallery_media_ids');
                if (galleryEl) galleryEl.value = Array.isArray(data.gallery_media_ids) ? data.gallery_media_ids.join(',') : (data.gallery_media_ids || '');
                var visibleFromEl = document.getElementById('visible_from');
                if (visibleFromEl) visibleFromEl.value = data.visible_from || '';
                var visibleUntilEl = document.getElementById('visible_until');
                if (visibleUntilEl) visibleUntilEl.value = data.visible_until || '';
                loadFilterableAttributesSelect(data.filterable_attribute_ids || []);
                renderFeaturedProducts(data.featured_products || [], data.featured_product_ids || []);
                updateSeoPreview();
                if (getStoreIdForSlugCheck() && (data.slug || document.getElementById('slug').value)) {
                    debouncedSlugCheck();
                }
            })
            .catch(function(err) {
                handleFetchError(err, t.loadError || t.saveError || 'Error');
                showForm(false);
            })
            .finally(function() { setContentLoading(false); });
    }

    var revisionsPage = 1;
    var revisionsHasMore = false;
    var revisionsCategoryId = null;

    function formatDiffValue(v) {
        if (v === null || v === undefined || v === '') return '—';
        if (typeof v === 'boolean') return v ? 'Yes' : 'No';
        return String(v);
    }

    function buildDiffHtml(props) {
        if (!props || !props.old) return '';
        var oldData = props.old || {};
        var newData = props.attributes || {};
        var parts = [];
        if (oldData.name !== undefined && oldData.name !== newData.name) {
            parts.push('<div class="small"><span class="text-danger">' + escapeHtml(formatDiffValue(oldData.name)) + '</span> → <span class="text-success">' + escapeHtml(formatDiffValue(newData.name)) + '</span></div>');
        }
        var pivotOld = oldData.pivot || {};
        var pivotNew = newData.pivot || {};
        Object.keys(pivotOld).forEach(function(storeId) {
            var po = pivotOld[storeId] || {};
            var pn = pivotNew[storeId] || {};
            ['is_active', 'include_in_menu', 'slug', 'description_above', 'description_below', 'h1_override', 'featured_snippet_paragraph', 'meta_title', 'meta_description', 'meta_robots', 'og_image_override', 'canonical_override', 'include_in_sitemap', 'faq_items', 'display_mode', 'sort_by', 'layout', 'subcategory_display', 'subcategory_columns', 'show_subcategories_above_products', 'subcategories_above_heading', 'product_columns', 'per_page', 'show_filter_sidebar', 'featured_products_heading', 'featured_products_columns', 'landing_cta_url', 'landing_cta_label'].forEach(function(k) {
                if (po[k] !== pn[k]) {
                    parts.push('<div class="small"><strong>Store ' + storeId + ' ' + k + ':</strong> <span class="text-danger">' + escapeHtml(formatDiffValue(po[k])) + '</span> → <span class="text-success">' + escapeHtml(formatDiffValue(pn[k])) + '</span></div>');
                }
            });
        });
        var caOld = oldData.custom_attributes || {};
        var caNew = newData.custom_attributes || {};
        var allKeys = Object.keys(caOld).concat(Object.keys(caNew)).filter(function(k, i, arr) { return arr.indexOf(k) === i; });
        allKeys.forEach(function(k) {
            if (caOld[k] !== caNew[k]) {
                parts.push('<div class="small"><strong>' + escapeHtml(k) + ':</strong> <span class="text-danger">' + escapeHtml(formatDiffValue(caOld[k])) + '</span> → <span class="text-success">' + escapeHtml(formatDiffValue(caNew[k])) + '</span></div>');
            }
        });
        return parts.length ? '<div class="mt-1 revision-diff">' + parts.join('') + '</div>' : '';
    }

    function appendRevisionsItems(listEl, revisions, categoryId) {
        revisions.forEach(function(r) {
            var item = document.createElement('div');
            item.className = 'list-group-item d-flex justify-content-between align-items-start py-2 px-3 gap-2';
            var desc = (r.description || '').replace(/\bupdated\b/gi, 'Updated').replace(/\bcreated\b/gi, 'Created').replace(/\bdeleted\b/gi, 'Deleted');
            var date = r.created_at ? new Date(r.created_at).toLocaleString(locale) : '';
            var diffHtml = buildDiffHtml(r.properties || {});
            var canRevert = r.properties && r.properties.old;
            var actionHtml = '';
            if (canRevert && revertUrl && categoryId) {
                var rUrl = revertUrl.replace('__ID__', String(categoryId)).replace('__ACTIVITY_ID__', String(r.id));
                actionHtml = '<div class="flex-shrink-0"><button type="button" class="btn btn-sm btn-light-primary revision-revert-btn" data-revert-url="' + escapeHtml(rUrl) + '" title="' + (t.revertToRevision || 'Revert to this version') + '">' + (t.revertToRevision || 'Revert') + '</button></div>';
            }
            item.innerHTML = '<div class="me-auto flex-grow-1 min-w-0"><small class="fw-semibold">' + (desc || '—') + '</small><br><span class="text-muted small">' + (r.causer_name || '') + ' · ' + date + '</span>' + diffHtml + '</div>' + actionHtml;
            listEl.appendChild(item);
        });
        listEl.querySelectorAll('.revision-revert-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                var url = btn.getAttribute('data-revert-url');
                if (!url) return;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: t.revertToRevision || 'Revert',
                        text: 'Restore category to this version?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: t.revertToRevision || 'Revert',
                        cancelButtonText: t.cancel || 'Cancel'
                    }).then(function(result) {
                        if (result.isConfirmed) doRevert(url, listEl);
                    });
                } else if (confirm(t.revertToRevision || 'Revert to this version?')) {
                    doRevert(url, listEl);
                }
            });
        });
    }

    function doRevert(url, listEl) {
        fetch(url, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json' },
            body: JSON.stringify({})
        })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res.reverted) {
                    showSuccessToast(t.revertRevisionSuccess || 'Category reverted');
                    if (selectedNodeId) {
                        loadCategory(selectedNodeId);
                        loadRevisions(revisionsCategoryId, 1, false);
                    }
                } else {
                    showErrorToast(res.message || t.revertNoData || 'Cannot revert');
                }
            })
            .catch(function() {
                showErrorToast(t.saveError || 'Error');
            });
    }

    function loadRevisions(categoryId, page, append) {
        var listEl = document.getElementById('category-revisions-list');
        if (!listEl || !revisionsUrl) return;
        var baseUrl = revisionsUrl.replace('__ID__', String(categoryId));
        var url = baseUrl + (baseUrl.indexOf('?') >= 0 ? '&' : '?') + 'page=' + (page || 1) + '&per_page=10';
        if (!append) {
            listEl.innerHTML = '<p class="text-muted small mb-0 py-2">' + (t.loading || 'Loading...') + '</p>';
        } else {
            var loadMoreWrap = document.getElementById('revisions-load-more');
            if (loadMoreWrap) loadMoreWrap.innerHTML = '<span class="text-muted small">' + (t.loading || 'Loading...') + '</span>';
        }
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                var revisions = res.revisions || [];
                var meta = res.meta || {};
                revisionsHasMore = meta.has_more === true;
                revisionsPage = meta.page || page || 1;
                revisionsCategoryId = categoryId;
                if (!append) listEl.innerHTML = '';
                if (!append && revisions.length === 0) {
                    var emptyEl = document.createElement('p');
                    emptyEl.className = 'text-muted small mb-0';
                    emptyEl.textContent = t.noRevisionsYet || 'No changes recorded yet.';
                    listEl.appendChild(emptyEl);
                } else if (revisions.length > 0) {
                    var loadMoreWrap = document.getElementById('revisions-load-more');
                    if (loadMoreWrap) loadMoreWrap.remove();
                    appendRevisionsItems(listEl, revisions, categoryId);
                    if (revisionsHasMore) {
                        var wrap = document.createElement('div');
                        wrap.className = 'list-group-item border-0 py-2';
                        wrap.id = 'revisions-load-more';
                        wrap.innerHTML = '<button type="button" class="btn btn-sm btn-light-primary w-100" id="revisions-load-more-btn">' + (t.loadMore || 'Load more') + '</button>';
                        listEl.appendChild(wrap);
                        document.getElementById('revisions-load-more-btn').onclick = function() {
                            loadRevisions(revisionsCategoryId, revisionsPage + 1, true);
                        };
                    }
                }
            })
            .catch(function() {
                if (!append) {
                    listEl.innerHTML = '';
                    var errEl = document.createElement('p');
                    errEl.className = 'text-muted small mb-0';
                    errEl.textContent = t.saveError || 'Error loading history';
                    listEl.appendChild(errEl);
                }
            });
    }

    function loadRedirects(categoryId) {
        var listEl = document.getElementById('category-redirects-list');
        var placeholder = document.getElementById('redirects-placeholder');
        if (!listEl || !redirectsUrl) return;
        var url = redirectsUrl.replace('__ID__', String(categoryId));
        listEl.innerHTML = '';
        if (placeholder) {
            var loadingEl = document.createElement('p');
            loadingEl.className = 'text-muted small mb-0';
            loadingEl.textContent = t.loading || 'Loading...';
            listEl.appendChild(loadingEl);
        }
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                var redirects = res.redirects || [];
                listEl.innerHTML = '';
                if (redirects.length === 0) {
                    var emptyEl = document.createElement('p');
                    emptyEl.className = 'text-muted small mb-0';
                    emptyEl.textContent = t.noRedirectsYet || 'No redirects created for this category.';
                    listEl.appendChild(emptyEl);
                } else {
                    redirects.forEach(function(r) {
                        var item = document.createElement('div');
                        item.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-start py-2 px-3';
                        var fromPath = (r.request_path || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                        var toPath = (r.target_path || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                        var date = r.created_at ? new Date(r.created_at).toLocaleString(locale) : '';
                        item.innerHTML = '<div class="ms-2 me-auto"><small class="fw-semibold">/' + fromPath + ' → /' + toPath + '</small><br><span class="text-muted small">' + (r.store_name || '') + ' · ' + (r.user_name || '') + ' · ' + date + '</span></div>';
                        listEl.appendChild(item);
                    });
                }
            })
            .catch(function() {
                listEl.innerHTML = '';
                var errEl = document.createElement('p');
                errEl.className = 'text-muted small mb-0';
                errEl.textContent = t.saveError || 'Error loading redirects';
                listEl.appendChild(errEl);
            });
    }

    function addCustomFieldRow(code, value) {
        var listEl = document.getElementById('custom-fields-list');
        if (!listEl) return null;
        var codeLabel = t.customFieldCode || 'Code';
        var valueLabel = t.customFieldValue || 'Value';
        var row = document.createElement('div');
        row.className = 'd-flex gap-2 align-items-center mb-3 custom-field-row';
        row.innerHTML = '<input type="text" class="form-control form-control-sm custom-field-code" placeholder="' + (codeLabel || '').replace(/"/g, '&quot;') + '" value="' + (code || '').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;') + '" style="max-width: 180px">' +
            '<input type="text" class="form-control form-control-sm custom-field-value flex-grow-1" placeholder="' + (valueLabel || '').replace(/"/g, '&quot;') + '" value="' + (value != null ? String(value).replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;') : '') + '">' +
            '<button type="button" class="btn btn-sm btn-icon btn-light-danger btn-remove-custom-field" aria-label="Remove"><i class="ki-duotone ki-trash fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></button>';
        listEl.appendChild(row);
        row.querySelector('.btn-remove-custom-field').addEventListener('click', function() { row.remove(); });
        return row;
    }

    function renderCustomFields(attrs) {
        var listEl = document.getElementById('custom-fields-list');
        if (!listEl) return;
        listEl.innerHTML = '';
        if (typeof attrs === 'object' && attrs !== null) {
            Object.keys(attrs).forEach(function(code) {
                if (code && String(code).trim()) addCustomFieldRow(code, attrs[code]);
            });
        }
    }

    document.getElementById('btn-add-custom-field')?.addEventListener('click', function() {
        addCustomFieldRow('', '');
    });

    var faqRowCounter = 0;
    function addFaqRow(question, answer) {
        var listEl = document.getElementById('faq-items-list');
        if (!listEl) return null;
        faqRowCounter += 1;
        var collapseId = 'faq-collapse-' + faqRowCounter;
        var qLabel = (t.faqQuestion || 'Question').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        var aLabel = (t.faqAnswer || 'Answer').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        var removeLabel = (t.faqRemove || 'Remove').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        var qVal = (question || '').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        var aVal = (answer || '').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        var headerText = (question || '').trim();
        if (!headerText) headerText = t.faqNew || 'New FAQ';
        else if (headerText.length > 60) headerText = headerText.substring(0, 57) + '...';
        var row = document.createElement('div');
        row.className = 'card card-bordered mb-2 faq-item-row';
        row.innerHTML = '<div class="card-header py-2 px-3 d-flex align-items-center justify-content-between cursor-pointer collapsed" data-bs-toggle="collapse" data-bs-target="#' + collapseId + '" aria-expanded="false" aria-controls="' + collapseId + '">' +
            '<span class="faq-header-text text-gray-700 small">' + headerText.replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;') + '</span>' +
            '<i class="ki-duotone ki-down fs-6 faq-chevron"><span class="path1"></span><span class="path2"></span></i>' +
            '</div>' +
            '<div id="' + collapseId + '" class="collapse" data-bs-parent="#faq-items-list">' +
            '<div class="card-body p-3 pt-2">' +
            '<div class="row g-2">' +
            '<div class="col-12"><label class="form-label small">' + qLabel + '</label><input type="text" class="form-control form-control-sm faq-question" placeholder="' + qLabel + '" value="' + qVal + '" maxlength="500"></div>' +
            '<div class="col-12"><label class="form-label small">' + aLabel + '</label><textarea class="form-control form-control-sm faq-answer" rows="2" placeholder="' + aLabel + '" maxlength="2000">' + aVal + '</textarea></div>' +
            '<div class="col-12"><button type="button" class="btn btn-sm btn-light-danger btn-remove-faq"><i class="ki-duotone ki-trash fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i> ' + removeLabel + '</button></div>' +
            '</div></div></div></div>';
        listEl.appendChild(row);
        row.querySelector('.btn-remove-faq').addEventListener('click', function(e) { e.stopPropagation(); row.remove(); });
        row.querySelector('.faq-question').addEventListener('input', function() {
            var txt = this.value.trim();
            var header = row.querySelector('.faq-header-text');
            if (header) header.textContent = txt || (t.faqNew || 'New FAQ');
        });
        return row;
    }

    function renderFaqItems(items) {
        var listEl = document.getElementById('faq-items-list');
        if (!listEl) return;
        listEl.innerHTML = '';
        if (Array.isArray(items) && items.length > 0) {
            items.forEach(function(item) {
                var q = (item && item.question) || '';
                var a = (item && item.answer) || '';
                addFaqRow(q, a);
            });
        }
    }

    document.getElementById('btn-add-faq')?.addEventListener('click', function() {
        addFaqRow('', '');
    });

    function updateHeroImageUI(url) {
        var preview = document.getElementById('hero-image-preview');
        var placeholder = document.getElementById('hero-image-placeholder');
        var removeBtn = document.getElementById('btn-remove-hero');
        if (preview) preview.style.backgroundImage = url ? 'url(' + url + ')' : '';
        if (placeholder) placeholder.classList.toggle('d-none', !!url);
        if (removeBtn) removeBtn.classList.toggle('d-none', !url);
    }

    var heroImageZone = document.getElementById('hero-image-zone');
    var heroImageInput = document.getElementById('hero-image-input');
    if (heroImageZone && heroImageInput) {
        heroImageZone.addEventListener('click', function() { heroImageInput.click(); });
        heroImageInput.addEventListener('change', function() {
            if (!this.files || !this.files[0] || !mediaUploadUrl) return;
            var fd = new FormData();
            fd.append('file', this.files[0]);
            fd.append('_token', csrf);
            if (categoryHeroFolderId) fd.append('folder_id', categoryHeroFolderId);
            fetch(mediaUploadUrl, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } })
                .then(function(r) { return r.json(); })
                .then(function(d) {
                    var id = d && d.media && d.media.id;
                    if (id) {
                        document.getElementById('hero-media-id').value = id;
                        updateHeroImageUI(d.media.url || d.media.getUrl || '');
                    }
                });
            this.value = '';
        });
    }
    document.getElementById('btn-remove-hero')?.addEventListener('click', function() {
        document.getElementById('hero-media-id').value = '';
        var urlInput = document.getElementById('hero-image-url');
        if (urlInput) urlInput.value = '';
        updateHeroImageUI(null);
    });
    document.getElementById('hero-image-url')?.addEventListener('input', function() {
        var url = this.value ? this.value.trim() : '';
        if (!url) {
            var mid = document.getElementById('hero-media-id');
            if (!mid || !mid.value) updateHeroImageUI(null);
            return;
        }
        if (!url.startsWith('http')) url = window.location.origin + (url.startsWith('/') ? url : '/' + url);
        updateHeroImageUI(url);
    });

    document.getElementById('btn-hero-select-gallery')?.addEventListener('click', function() {
        if (typeof MediaPicker === 'undefined' || !MediaPicker.open) return;
        MediaPicker.open({
            onSelect: function(item) {
                if (item && item.id) {
                    document.getElementById('hero-media-id').value = item.id;
                    var url = item.url || '';
                    if (url && !url.startsWith('http')) {
                        url = (url.startsWith('/') ? '' : '/') + url;
                        url = window.location.origin + (url.startsWith('/') ? url : '/' + url);
                    }
                    updateHeroImageUI(url);
                }
            }
        });
    });

    function updateGalleryPreview(items) {
        var el = document.getElementById('gallery-media-preview');
        if (!el) return;
        el.innerHTML = '';
        (items || []).forEach(function(it) {
            var img = document.createElement('img');
            img.src = it.url || '';
            img.alt = '';
            img.className = 'rounded border';
            img.style.width = '48px';
            img.style.height = '48px';
            img.style.objectFit = 'cover';
            el.appendChild(img);
        });
    }
    function updateOgImageUI(url) {
        var preview = document.getElementById('og-image-preview');
        var placeholder = document.getElementById('og-image-placeholder');
        var removeBtn = document.getElementById('btn-remove-og');
        if (preview) preview.style.backgroundImage = url ? 'url(' + url + ')' : '';
        if (placeholder) placeholder.classList.toggle('d-none', !!url);
        if (removeBtn) removeBtn.classList.toggle('d-none', !url);
    }
    var ogImageZone = document.getElementById('og-image-zone');
    var ogImageInput = document.getElementById('og-image-input');
    if (ogImageZone && ogImageInput) {
        ogImageZone.addEventListener('click', function() { ogImageInput.click(); });
        ogImageInput.addEventListener('change', function() {
            if (!this.files || !this.files[0] || !mediaUploadUrl) return;
            var fd = new FormData();
            fd.append('file', this.files[0]);
            fd.append('_token', csrf);
            if (categoryOgFolderId) fd.append('folder_id', categoryOgFolderId);
            fetch(mediaUploadUrl, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } })
                .then(function(r) { return r.json(); })
                .then(function(d) {
                    var id = d && d.media && d.media.id;
                    if (id) {
                        document.getElementById('og-image-media-id').value = id;
                        updateOgImageUI(d.media.url || d.media.getUrl || '');
                        document.getElementById('og_image_override').value = '';
                    }
                });
            this.value = '';
        });
    }
    document.getElementById('btn-remove-og')?.addEventListener('click', function() {
        document.getElementById('og-image-media-id').value = '';
        document.getElementById('og_image_override').value = '';
        updateOgImageUI(null);
    });
    document.getElementById('btn-og-select-gallery')?.addEventListener('click', function() {
        if (typeof MediaPicker === 'undefined' || !MediaPicker.open) return;
        MediaPicker.open({
            onSelect: function(item) {
                if (item && item.id) {
                    document.getElementById('og-image-media-id').value = item.id;
                    var url = item.url || '';
                    if (url && !url.startsWith('http')) url = window.location.origin + (url.startsWith('/') ? url : '/' + url);
                    updateOgImageUI(url);
                    document.getElementById('og_image_override').value = '';
                }
            }
        });
    });
    document.getElementById('og_image_override')?.addEventListener('input', function() {
        var url = this.value ? this.value.trim() : '';
        if (url) {
            if (!url.startsWith('http')) url = window.location.origin + (url.startsWith('/') ? url : '/' + url);
            updateOgImageUI(url);
            document.getElementById('og-image-media-id').value = '';
        } else if (!document.getElementById('og-image-media-id').value) {
            updateOgImageUI(null);
        }
    });

    document.getElementById('btn-gallery-select')?.addEventListener('click', function() {
        if (typeof MediaPicker === 'undefined' || !MediaPicker.open) return;
        MediaPicker.open({
            multiple: true,
            onSelect: function(selected) {
                var arr = Array.isArray(selected) ? selected : (selected ? [selected] : []);
                var ids = arr.map(function(it) { return it && it.id ? it.id : 0; }).filter(Boolean);
                var input = document.getElementById('gallery_media_ids');
                if (input) input.value = ids.join(',');
                updateGalleryPreview(arr);
            }
        });
    });

    function loadFilterableAttributesSelect(selectedIds) {
        var sel = document.getElementById('filterable_attribute_ids');
        if (!sel || !attributesSearchUrl) return;
        sel.innerHTML = '';
        fetch(attributesSearchUrl + '?search=', { headers: { 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                var list = (d.data || d) || [];
                list.forEach(function(a) {
                    var opt = document.createElement('option');
                    opt.value = a.id;
                    opt.textContent = (a.name || a.code || '') + (a.code ? ' (' + a.code + ')' : '');
                    opt.selected = selectedIds.some(function(s) { return s == a.id; });
                    sel.appendChild(opt);
                });
            });
    }
    document.getElementById('btn-clear-filterable-attributes')?.addEventListener('click', function() {
        var sel = document.getElementById('filterable_attribute_ids');
        if (sel) { [].forEach.call(sel.options, function(o) { o.selected = false; }); }
    });

    var featuredProductsList = [];
    function renderFeaturedProducts(productsWithNames, ids) {
        featuredProductsList = ids && ids.length ? ids.map(function(id, i) {
            var p = (productsWithNames || []).find(function(x) { return x.id == id; });
            return { id: id, name: p ? p.name : 'ID ' + id, sku: p ? p.sku : '' };
        }) : [];
        var listEl = document.getElementById('featured-products-list');
        if (!listEl) return;
        listEl.innerHTML = '';
        featuredProductsList.forEach(function(p) {
            var item = document.createElement('div');
            item.className = 'list-group-item d-flex justify-content-between align-items-center py-2 featured-product-row';
            item.dataset.productId = p.id;
            item.innerHTML = '<span>' + (p.name || '').replace(/</g, '&lt;') + (p.sku ? ' <code class="small">' + (p.sku || '').replace(/</g, '&lt;') + '</code>' : '') + '</span>' +
                '<button type="button" class="btn btn-sm btn-light-danger btn-remove-featured"><i class="ki-duotone ki-trash fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i></button>';
            listEl.appendChild(item);
            item.querySelector('.btn-remove-featured').addEventListener('click', function() {
                featuredProductsList = featuredProductsList.filter(function(x) { return x.id != p.id; });
                renderFeaturedProducts(featuredProductsList, featuredProductsList.map(function(x) { return x.id; }));
            });
        });
    }
    document.getElementById('featured-products-list')?.addEventListener('click', function(e) {
        var btn = e.target.closest('.btn-remove-featured');
        if (btn) { e.preventDefault(); }
    });

    var productPickerMode = 'products';
    function openProductPickerModal(mode) {
        productPickerMode = mode || 'products';
        var cid = document.getElementById('category-id').value;
        if (!cid || !productsSearchUrl || !productPickerModal) return;
        currentProductIds = productPickerMode === 'featured' ? featuredProductsList.map(function(p) { return String(p.id); }) : allProductsInCategory.map(function(p) { return String(p.id); });
        if (productSearchInput) productSearchInput.value = '';
        if (productSearchResults) productSearchResults.innerHTML = '<p class="text-muted small mb-0">' + (t.search_products_hint || 'Type to search products.') + '</p>';
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            var modal = new bootstrap.Modal(productPickerModal);
            modal.show();
            setTimeout(function() { if (productSearchInput) { productSearchInput.focus(); searchProductsForCategory(''); } }, 300);
        }
    }

    document.getElementById('btn-add-featured-product')?.addEventListener('click', function() {
        openProductPickerModal('featured');
    });

    /* --- Products in category: Lazy load, Sortable, search --- */
    var productsSortable = null;
    var allProductsInCategory = [];
    var productsPage = 1;
    var productsPerPage = (typeof CatalogUtils !== 'undefined' && CatalogUtils.PRODUCTS_PER_PAGE) ? CatalogUtils.PRODUCTS_PER_PAGE : 20;
    var productsSearchFilter = '';
    var productsTotal = 0;
    var productsLastPage = 1;
    var productsLoading = false;
    var productsLoadMoreBtn = null;

    function loadProductsPage(categoryId, page, replace) {
        if (!categoryId || productsLoading) return;
        productsLoading = true;
        if (replace) {
            allProductsInCategory = [];
            productsPage = 1;
            renderProductsSkeleton();
        }
        var storeId = getStoreId();
        var url = categoriesBaseUrl + '/' + categoryId + '/products?page=' + page + '&per_page=' + productsPerPage;
        if (storeId) url += '&store_id=' + storeId;
        if (productsSearchFilter) url += '&search=' + encodeURIComponent(productsSearchFilter);
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                productsLoading = false;
                var list = res.data || [];
                productsTotal = (res.meta && res.meta.total) || list.length;
                productsLastPage = (res.meta && res.meta.last_page) || 1;
                if (replace) allProductsInCategory = list; else allProductsInCategory = allProductsInCategory.concat(list);
                productsPage = (res.meta && res.meta.current_page) || page;
                renderProductsPage();
            })
            .catch(function() {
                productsLoading = false;
                if (replace) { allProductsInCategory = []; renderProductsPage(); }
            });
    }

    function renderProducts(products) {
        allProductsInCategory = products || [];
        productsPage = 1;
        productsTotal = allProductsInCategory.length;
        productsLastPage = 1;
        renderProductsPage();
    }

    function getFilteredProducts() {
        if (!productsSearchFilter) return allProductsInCategory;
        var q = productsSearchFilter.toLowerCase();
        return allProductsInCategory.filter(function(p) {
            return (p.name || '').toLowerCase().indexOf(q) >= 0 ||
                (p.sku || '').toLowerCase().indexOf(q) >= 0 ||
                (p.type || '').toLowerCase().indexOf(q) >= 0;
        });
    }

    function renderProductsPage() {
        var tbody = document.getElementById('products-tbody');
        var empty = document.getElementById('products-empty');
        if (tbody) tbody.classList.remove('skeleton-loading');
        var paginationNav = document.getElementById('products-pagination');
        var paginationInfo = document.getElementById('products-pagination-info');
        if (!tbody) return;
        var displayProducts = productsSearchFilter ? getFilteredProducts() : allProductsInCategory;
        var total = productsTotal > 0 ? productsTotal : displayProducts.length;
        tbody.innerHTML = '';
        var rowTpl = document.getElementById('product-row-tpl');
        displayProducts.forEach(function(p, i) {
            var pos = displayProducts.findIndex(function(x) { return x.id === p.id; });
            var tr = rowTpl ? document.importNode(rowTpl.content, true).querySelector('tr') : (function() { var r = document.createElement('tr'); r.innerHTML = '<td></td><td></td><td></td><td></td><td></td><td></td><td></td>'; return r; })();
            tr.dataset.productId = p.id;
            var editUrl = p.edit_url || (window.__CATEGORIES_INDEX_CONFIG__ && window.__CATEGORIES_INDEX_CONFIG__.urls ? window.__CATEGORIES_INDEX_CONFIG__.urls.categoriesBase.replace('/categories', '') + '/products/' + p.id + '/edit' : '#');
            var storefrontUrl = p.storefront_url || '#';
            var nameLink = tr.querySelector('.product-name-link');
            var nameText = tr.querySelector('.product-name-text');
            if (editUrl !== '#' && nameLink) {
                nameLink.href = editUrl;
                nameLink.textContent = p.name || '-';
                nameLink.classList.remove('d-none');
            } else if (nameText) {
                nameText.textContent = p.name || '-';
            }
            var skuEl = tr.querySelector('.product-sku');
            if (skuEl) skuEl.textContent = p.sku || '—';
            var typeEl = tr.querySelector('.product-type');
            if (typeEl) typeEl.textContent = p.type || 'simple';
            var priceEl = tr.querySelector('.product-price');
            if (priceEl) priceEl.textContent = p.price || '—';
            var posEl = tr.querySelector('.product-position');
            if (posEl) posEl.textContent = String(p.position != null ? p.position : pos);
            var prevCell = tr.querySelector('.product-preview-cell');
            if (prevCell && storefrontUrl !== '#') {
                var a = document.createElement('a');
                a.href = storefrontUrl;
                a.target = '_blank';
                a.rel = 'noopener';
                a.className = 'btn btn-sm btn-icon btn-light';
                a.setAttribute('data-bs-toggle', 'tooltip');
                a.title = t.previewInStorefront || 'Preview';
                a.innerHTML = '<i class="ki-duotone ki-eye fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>';
                prevCell.appendChild(a);
            }
            tbody.appendChild(tr);
        });
        if (empty) empty.classList.toggle('d-none', total > 0);
        if (paginationNav) {
            var showPagination = total > 0;
            paginationNav.classList.toggle('d-none', !showPagination);
            if (paginationInfo && total > 0) {
                paginationInfo.textContent = displayProducts.length + ' / ' + total + (productsPage < productsLastPage ? ' (' + (t.loadMore || 'Load more') + ')' : '');
            }
            var nav = document.getElementById('products-pagination-nav');
            if (nav) {
                nav.innerHTML = '';
                if (productsPage < productsLastPage) {
                    var cid = document.getElementById('category-id').value;
                    var li = document.createElement('li');
                    li.className = 'page-item';
                    li.innerHTML = '<button type="button" class="page-link" id="products-load-more-btn">' + (t.loadMore || 'Load more') + '</button>';
                    nav.appendChild(li);
                    var loadMoreBtn = document.getElementById('products-load-more-btn');
                    if (loadMoreBtn && cid) {
                        loadMoreBtn.onclick = function() {
                            if (!productsLoading && cid) loadProductsPage(cid, productsPage + 1, false);
                        };
                    }
                }
            }
        }
        initProductsSortable();
    }

    function initProductsSortable() {
        var tbody = document.getElementById('products-tbody');
        if (productsSortable) { try { productsSortable.destroy(); } catch (e) {} productsSortable = null; }
        if (typeof Sortable === 'function' && tbody && tbody.children.length) {
            try {
                productsSortable = new Sortable(tbody, {
                    handle: '.cursor-move',
                    animation: 150,
                    onEnd: function() {
                        var cid = document.getElementById('category-id').value;
                        if (!cid) return;
                        var ids = Array.from(tbody.querySelectorAll('tr')).map(function(r) { return r.dataset.productId; });
                        fetch(categoriesBaseUrl + '/' + cid + '/products/reorder', {
                            method: 'PUT',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrf,
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({ product_ids: ids, _token: csrf })
                        });
                    }
                });
            } catch (e) {
                if (typeof console !== 'undefined' && console.warn) console.warn('Products sortable init failed:', e);
            }
        }
    }

    function getTreeDataUrl() {
        if (!treeUrl) return '';
        var storeId = getStoreId();
        return storeId ? treeUrl + '?store_id=' + storeId : treeUrl;
    }

    function isDndEnabled() {
        try {
            var v = localStorage.getItem(dndStorageKey);
            return v === null ? true : v === '1' || v === 'true';
        } catch (e) { return true; }
    }

    function updateCategoryImageUI(url) {
        var preview = document.getElementById('image-preview');
        var placeholder = document.getElementById('image-upload-placeholder');
        var btnRemove = document.getElementById('btn-remove-image');
        if (url) {
            if (preview) {
                preview.style.backgroundImage = 'url(' + url + ')';
                preview.style.backgroundSize = 'cover';
            }
            if (placeholder) placeholder.classList.add('d-none');
            if (btnRemove) btnRemove.classList.remove('d-none');
        } else {
            if (preview) {
                preview.style.backgroundImage = '';
                preview.style.backgroundSize = '';
            }
            if (placeholder) placeholder.classList.remove('d-none');
            if (btnRemove) btnRemove.classList.add('d-none');
        }
    }

    function uploadCategoryImage(file) {
        if (!file || !file.type.startsWith('image/')) return;
        var statusEl = document.getElementById('image-upload-status');
        var imageMediaIdInput = document.getElementById('image-media-id');
        var removeImageInput = document.getElementById('remove-image');
        if (statusEl) {
            statusEl.classList.remove('d-none');
            statusEl.textContent = (t.loading || 'Loading') + '...';
        }
        var fd = new FormData();
        fd.append('file', file);
        fd.append('_token', csrf);
        if (categoryImageFolderId) fd.append('folder_id', categoryImageFolderId);
        fetch(mediaUploadUrl, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
        })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success && data.media) {
                    updateCategoryImageUI(data.media.url);
                    if (imageMediaIdInput) imageMediaIdInput.value = data.media.id || '';
                    if (removeImageInput) removeImageInput.value = '0';
                    if (statusEl) {
                        statusEl.textContent = t.mediaUploaded || 'Uploaded';
                        statusEl.classList.add('text-success');
                        setTimeout(function() { statusEl.classList.add('d-none'); }, 1500);
                    }
                } else {
                    if (statusEl) {
                        statusEl.textContent = data.message || (t.mediaUploadError || 'Upload failed');
                        statusEl.classList.add('text-danger');
                    }
                }
            })
            .catch(function() {
                if (statusEl) {
                    statusEl.textContent = t.mediaUploadError || 'Upload failed';
                    statusEl.classList.add('text-danger');
                }
            });
    }

    /* --- jsTree init (requires jQuery) --- */
    var hasJq = typeof $ !== 'undefined';
    var hasJstree = hasJq && $ && $.fn && !!$.fn.jstree;
    var treeEl = document.getElementById('category-tree');
    if (!hasJq || !hasJstree || !treeUrl) return;

    var $tree = $('#category-tree');
    if (!$tree.length) return;

    var dragState = { nodeId: null, oldParent: null, oldPosition: null };

    $tree.jstree({
        core: {
            data: function(node, cb) {
                var url = getTreeDataUrl();
                if (!url) { cb([]); return; }
                $.ajax({
                    url: url,
                    dataType: 'json',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                }).done(function(d) {
                    cb(Array.isArray(d) ? d : []);
                }).fail(function(x,s,e) {
                    cb([]);
                });
            },
            check_callback: function(op, node, par, pos, more) {
                if (op === 'delete_node' && node && node.type === 'root') return false;
                if (op === 'move_node') {
                    if (!isDndEnabled()) return false;
                    if (node && node.type === 'root') return false;
                    if (par && par !== '#') {
                        var parNode = $tree.jstree('get_node', par);
                        var nodeRoot = (node.li_attr && node.li_attr['data-root-id']) ? node.li_attr['data-root-id'] : null;
                        var parRoot = (parNode && parNode.li_attr && parNode.li_attr['data-root-id']) ? parNode.li_attr['data-root-id'] : null;
                        if (nodeRoot && parRoot && nodeRoot !== parRoot) {
                            setTimeout(function() {
                                if (typeof Swal !== 'undefined') {
                                    Swal.fire({
                                        icon: 'warning',
                                        title: t.cannotMoveToDifferentRoot || 'Cannot move to different root',
                                        timer: 2500,
                                        showConfirmButton: false
                                    });
                                }
                            }, 150);
                            return false;
                        }
                    }
                }
                return true;
            }
        },
        plugins: ['types', 'contextmenu', 'dnd'],
        types: {
            root: { icon: 'fa fa-sitemap' },
            folder: {},
            default: {}
        },
        contextmenu: {
            select_node: false,
            items: function(node) {
                var isRoot = node.type === 'root';
                return {
                    add_child: {
                        separator_before: false,
                        separator_after: false,
                        label: t.contextCreate || 'Create',
                        action: function(obj) {
                            var inst = $.jstree.reference(obj.reference);
                            var n = inst ? inst.get_node(obj.reference) : null;
                            if (!n) return;
                            openNewCategoryModal({
                                parentNodeId: n.id,
                                parentNode: node,
                                onCreated: function(newId) {
                                    $tree.jstree('refresh');
                                    setTimeout(function() {
                                        $tree.jstree('open_node', node);
                                        $tree.jstree('select_node', newId);
                                        selectedNodeId = newId;
                                        loadCategory(newId);
                                    }, 500);
                                },
                                onError: function(msg) {
                                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: msg }); else alert(msg);
                                    $tree.jstree('refresh');
                                }
                            });
                        }
                    },
                    rename: {
                        label: t.contextRename || 'Rename',
                        action: function(obj) {
                            var n = $.jstree.reference(obj.reference).get_node(obj.reference);
                            if (n) $tree.jstree('edit', n);
                        }
                    },
                    duplicate: {
                        label: t.contextDuplicate || 'Duplicate',
                        _disabled: isRoot,
                        action: function(obj) {
                            var n = $.jstree.reference(obj.reference).get_node(obj.reference);
                            if (!n || !n.id || !duplicateWithOptionsUrl) return;
                            var catName = n.text || '';
                            var parentId = (n.parent && n.parent !== '#') ? n.parent : null;
                            var doDuplicate = function(withChildren) {
                                var storeId = getStoreId();
                                var body = { category_id: n.id, with_children: withChildren, _token: csrf };
                                if (storeId) body.store_id = storeId;
                                fetch(duplicateWithOptionsUrl, {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                    body: JSON.stringify(body)
                                })
                                    .then(function(r) { return r.json(); })
                                    .then(function(d) {
                                        if (d.id) {
                                            $tree.jstree('refresh');
                                            $tree.jstree('open_node', parentId || '#');
                                            setTimeout(function() { $tree.jstree('select_node', String(d.id)); }, 400);
                                            showSuccessToast(t.duplicateSuccess || 'Duplicated');
                                        }
                                    });
                            };
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'question',
                                    title: (t.duplicateConfirm || 'Duplicate {name}?').replace('{name}', catName),
                                    showDenyButton: true,
                                    showCancelButton: true,
                                    confirmButtonText: t.duplicateWithChildren || 'With subcategories',
                                    denyButtonText: t.duplicateParentOnly || 'Parent only',
                                    cancelButtonText: t.cancel || 'Cancel'
                                }).then(function(r) {
                                    if (r.isConfirmed) doDuplicate(true);
                                    else if (r.isDenied) doDuplicate(false);
                                });
                            } else if (confirm((t.duplicateConfirm || 'Duplicate?').replace('{name}', catName))) doDuplicate(false);
                        }
                    },
                    copy: {
                        label: t.contextCopy || 'Copy',
                        _disabled: isRoot,
                        separator_before: true,
                        action: function(obj) {
                            var n = $.jstree.reference(obj.reference).get_node(obj.reference);
                            if (!n || !n.id) return;
                            categoryClipboard = { action: 'copy', categoryId: n.id, categoryName: (n.text || '').replace(/\s*\(\d+\)\s*$/, '') };
                            showSuccessToast(t.copySuccess || 'Copied');
                        }
                    },
                    cut: {
                        label: t.contextCut || 'Cut',
                        _disabled: isRoot,
                        action: function(obj) {
                            var n = $.jstree.reference(obj.reference).get_node(obj.reference);
                            if (!n || !n.id) return;
                            categoryClipboard = { action: 'cut', categoryId: n.id, categoryName: (n.text || '').replace(/\s*\(\d+\)\s*$/, '') };
                            showSuccessToast(t.cutSuccess || 'Cut');
                        }
                    },
                    paste: {
                        label: t.contextPaste || 'Paste',
                        _disabled: !categoryClipboard || isRoot || (categoryClipboard && categoryClipboard.action === 'cut' && categoryClipboard.categoryId === String(node.id)),
                        action: function(obj) {
                            var n = $.jstree.reference(obj.reference).get_node(obj.reference);
                            if (!n || !n.id || !categoryClipboard) return;
                            var targetParentId = n.id;
                            var sourceId = categoryClipboard.categoryId;
                            var wasCut = categoryClipboard.action === 'cut';
                            if (wasCut) {
                                var body = { parent_id: targetParentId, _token: csrf };
                                var storeId = getStoreId();
                                if (storeId) body.store_id = storeId;
                                fetch(categoriesBaseUrl + '/' + sourceId + '/move', {
                                    method: 'PUT',
                                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                    body: JSON.stringify(body)
                                })
                                    .then(function(r) { return r.json().then(function(d) { return { ok: r.ok, data: d }; }); })
                                    .then(function(res) {
                                        if (res.ok && res.data && res.data.moved) {
                                            categoryClipboard = null;
                                            $tree.jstree('refresh');
                                            setTimeout(function() { $tree.jstree('open_node', targetParentId); $tree.jstree('select_node', sourceId); loadCategory(sourceId); }, 400);
                                            showSuccessToast(t.pasteSuccess || 'Pasted');
                                        } else if (res.data && res.data.error) {
                                            showErrorToast(res.data.error);
                                        }
                                    })
                                    .catch(function() { showErrorToast(t.saveError || 'Error'); });
                            } else {
                                var dupBody = { category_id: sourceId, with_children: true, target_parent_id: targetParentId, _token: csrf };
                                var storeId = getStoreId();
                                if (storeId) dupBody.store_id = storeId;
                                fetch(duplicateWithOptionsUrl, {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                    body: JSON.stringify(dupBody)
                                })
                                    .then(function(r) { return r.json(); })
                                    .then(function(d) {
                                        if (d.id) {
                                            $tree.jstree('refresh');
                                            setTimeout(function() { $tree.jstree('open_node', targetParentId); $tree.jstree('select_node', String(d.id)); loadCategory(String(d.id)); }, 400);
                                            showSuccessToast(t.pasteSuccess || 'Pasted');
                                        }
                                    })
                                    .catch(function() { showErrorToast(t.saveError || 'Error'); });
                            }
                        }
                    },
                    preview: {
                        label: t.previewCategory || 'Preview',
                        separator_before: true,
                        action: function(obj) {
                            var n = $.jstree.reference(obj.reference).get_node(obj.reference);
                            if (!n || !n.id) return;
                            var storeId = getStoreId();
                            var url = categoriesBaseUrl + '/' + n.id + (storeId ? '?store_id=' + storeId : '');
                            fetch(url, { headers: { 'Accept': 'application/json' } })
                                .then(function(r) { return r.json(); })
                                .then(function(d) {
                                    if (d.preview_url) window.open(d.preview_url, '_blank', 'noopener');
                                    else if (typeof Swal !== 'undefined') Swal.fire({ icon: 'info', title: t.noPreview || 'No preview URL available for this category' });
                                });
                        }
                    },
                    delete: {
                        label: t.contextDelete || 'Delete',
                        _disabled: isRoot,
                        action: function(obj) {
                            var n = $.jstree.reference(obj.reference).get_node(obj.reference);
                            if (!n || !n.id) return;
                            deleteWithUndo(n.id);
                        }
                    }
                };
            }
        }
    });

    $tree.on('rename_node.jstree', function(e, data) {
        var newName = (data.text || '').trim();
        var confirmMsg = (t.renameConfirm || 'Rename to "{name}"?').replace('{name}', newName);
        var doRename = function() {
            fetch(categoriesBaseUrl + '/' + data.node.id + '/rename', {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ name: newName, _token: csrf })
            })
                .then(function(r) { return r.json(); })
                .then(function(d) {
                    if (d.renamed && typeof Swal !== 'undefined') {
                        showSuccessToast(t.renameSuccess || 'Renamed');
                    } else if (!d.renamed) {
                        $tree.jstree('refresh');
                    }
                })
                .catch(function() { $tree.jstree('refresh'); });
        };
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'question',
                title: confirmMsg,
                showCancelButton: true,
                confirmButtonText: t.contextRename || 'Rename',
                cancelButtonText: t.cancel || 'Cancel'
            }).then(function(r) { if (r.isConfirmed) doRename(); else $tree.jstree('refresh'); });
        } else if (confirm(confirmMsg)) {
            doRename();
        } else {
            $tree.jstree('refresh');
        }
    });

    $(document).on('dnd_start.vakata.jstree', function(ev, dndData) {
        if (dndData.data && dndData.data.jstree && dndData.data.nodes && dndData.data.nodes.length === 1) {
            var nid = dndData.data.nodes[0];
            var node = $tree.jstree('get_node', nid);
            if (node) {
                var par = node.parent || '#';
                var parNode = (par && par !== '#') ? $tree.jstree('get_node', par) : $tree.jstree('get_node', '#');
                var pos = (parNode && parNode.children) ? parNode.children.indexOf(nid) : 0;
                if (pos < 0) pos = 0;
                dragState = { nodeId: nid, oldParent: par, oldPosition: pos };
            }
        }
    });

    $tree.on('move_node.jstree', function(e, data) {
        var nodeName = data.node.text;
        var newParentId = data.parent === '#' ? '#' : data.parent;
        var isReorder = (newParentId === dragState.oldParent);
        var parentLabel = newParentId === '#' ? (t.root || 'Root') : (($tree.jstree('get_node', newParentId) || {}).text || '');
        var msg = isReorder
            ? (t.reorderConfirm || 'Reorder {name}?').replace('{name}', '"' + nodeName + '"')
            : (t.moveConfirmDetail || 'Move {name} under {parent}?').replace('{name}', '"' + nodeName + '"').replace('{parent}', '"' + parentLabel + '"');
        if (!confirm(msg)) {
            $tree.jstree('move_node', data.node.id, dragState.oldParent, dragState.oldPosition);
            return;
        }
        var parent = data.parent === '#' ? null : data.parent;
        var body = { parent_id: parent, position: data.position, _token: csrf };
        var storeId = getStoreId();
        if (storeId) body.store_id = storeId;
        fetch(categoriesBaseUrl + '/' + data.node.id + '/move', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(body)
        })
            .then(function(r) { return r.json().then(function(d) { return { ok: r.ok, data: d }; }); })
            .then(function(res) {
                if (res.ok && res.data && res.data.moved) {
                    var oldParent = dragState.oldParent;
                    var oldPosition = dragState.oldPosition;
                    var nodeId = data.node.id;
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: t.moveSuccess || 'Moved',
                            showDenyButton: true,
                            denyButtonText: t.moveUndo || 'Undo',
                            timer: 5000,
                            timerProgressBar: true
                        }).then(function(r) {
                            if (r.isDenied) {
                                var undoBody = { parent_id: oldParent === '#' ? null : oldParent, position: oldPosition, _token: csrf };
                                var us = getStoreId();
                                if (us) undoBody.store_id = us;
                                fetch(categoriesBaseUrl + '/' + nodeId + '/move', {
                                    method: 'PUT',
                                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                    body: JSON.stringify(undoBody)
                                })
                                    .then(function(r2) { return r2.text().then(function(txt) { try { return { ok: r2.ok, data: JSON.parse(txt) }; } catch (e) { return { ok: false, data: {} }; } }); })
                                    .then(function(undoRes) {
                                        if (undoRes.ok && undoRes.data && undoRes.data.moved) {
                                            $tree.jstree('refresh');
                                            showSuccessToast(t.revertSuccess || 'Reverted');
                                        } else {
                                            var err = (undoRes.data && undoRes.data.error) || (t.saveError || 'Error');
                                            showErrorToast(err || t.saveError || 'Error');
                                        }
                                    })
                                    .catch(function(err) { handleFetchError(err, t.saveError || 'Error'); });
                            }
                        });
                    }
                } else {
                    if (res.data && res.data.error) showErrorToast(res.data.error);
                    $tree.jstree('move_node', data.node.id, dragState.oldParent, dragState.oldPosition);
                }
            })
            .catch(function(err) {
                handleFetchError(err, t.saveError || 'Error');
                $tree.jstree('move_node', data.node.id, dragState.oldParent, dragState.oldPosition);
            });
    });

    /* --- Event bindings --- */
    var scopeStore = document.getElementById('scope-store');
    if (scopeStore) {
        scopeStore.addEventListener('change', function() {
            $tree.jstree('refresh');
            if (selectedNodeId) loadCategory(selectedNodeId);
            updateStoreScopeFields();
        });
    }

    var toggleDnd = document.getElementById('toggle-drag-drop');
    if (toggleDnd) {
        var savedDnd = localStorage.getItem(dndStorageKey);
        toggleDnd.checked = savedDnd === null ? true : (savedDnd === '1' || savedDnd === 'true');
        toggleDnd.addEventListener('change', function() {
            try { localStorage.setItem(dndStorageKey, this.checked ? '1' : '0'); } catch (e) {}
        });
    }

    var searchInput = document.getElementById('category-tree-search');
    if (searchInput) {
        var searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            var v = (this.value || '').trim().toLowerCase();
            searchTimeout = setTimeout(function() {
                var inst = $tree.jstree(true);
                if (!inst) return;
                if (!v) { inst.show_all(); return; }
                var root = inst.get_node('#');
                if (!root || !root.children_d) return;
                var toShow = {};
                root.children_d.forEach(function(id) {
                    var n = inst.get_node(id);
                    if (!n) return;
                    if (n.text && n.text.toLowerCase().indexOf(v) >= 0) {
                        toShow[id] = 1;
                        (n.parents || []).forEach(function(pid) { if (pid && pid !== '#') toShow[pid] = 1; });
                    }
                });
                root.children_d.forEach(function(id) {
                    inst[toShow[id] ? 'show_node' : 'hide_node'](id);
                });
                Object.keys(toShow).forEach(function(id) { inst.open_node(id, false, 0); });
            }, 250);
        });
    }

    $tree.on('ready.jstree', function() {
        updateStoreScopeFields();
        if (defaultCategoryId) $tree.jstree('select_node', String(defaultCategoryId));
    });

    /* --- Real-time collaboration: polling (every 12s) --- */
    var treePollInterval = 12000;
    var lastTreeHash = '';
    function getTreeHash(data) {
        return JSON.stringify(data, ['id', 'text', 'children']);
    }
    setInterval(function() {
        if (!treeUrl) return;
        var url = getTreeDataUrl();
        if (!url) return;
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var arr = Array.isArray(data) ? data : [];
                var hash = getTreeHash(arr);
                if (lastTreeHash && lastTreeHash !== hash) {
                    var wasSelected = selectedNodeId;
                    $tree.jstree('refresh');
                    if (wasSelected) {
                        setTimeout(function() {
                            try { $tree.jstree('select_node', wasSelected); } catch (e) {}
                        }, 500);
                    }
                }
                lastTreeHash = hash;
            })
            .catch(function() {});
    }, treePollInterval);

    $tree.on('select_node.jstree', function(e, data) {
        var ev = e.originalEvent;
        var target = ev && ev.target;
        if (ev && ev.button === 2) {
            /* Right-click: show context menu only, don't select - revert selection */
            $tree.jstree('deselect_node', data.node.id);
            if (selectedNodeId) $tree.jstree('select_node', selectedNodeId, true);
            return;
        }
        if (target && typeof target.closest === 'function' && target.closest('.jstree-ocl')) {
            /* User clicked expand/collapse icon only - don't load category, revert selection */
            $tree.jstree('deselect_node', data.node.id);
            if (selectedNodeId) $tree.jstree('select_node', selectedNodeId, true);
            return;
        }
        selectedNodeId = data.node.id;
        var btnAddSub = document.getElementById('btn-add-sub');
        if (btnAddSub) btnAddSub.disabled = false;
        loadCategory(selectedNodeId);
    });

    var btnAddRoot = document.getElementById('btn-add-root');
    if (btnAddRoot) {
        btnAddRoot.addEventListener('click', function() {
            openNewCategoryModal({
                parentNodeId: null,
                parentNode: null,
                onCreated: function(newId) {
                    $tree.jstree('refresh');
                    setTimeout(function() {
                        $tree.jstree('select_node', newId);
                        selectedNodeId = newId;
                        loadCategory(newId);
                    }, 500);
                },
                onError: function(msg) {
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: msg }); else alert(msg);
                    $tree.jstree('refresh');
                }
            });
        });
    }

    var btnAddSub = document.getElementById('btn-add-sub');
    if (btnAddSub) {
        btnAddSub.addEventListener('click', function() {
            if (!selectedNodeId) return;
            var parentNode = $tree.jstree('get_node', selectedNodeId);
            openNewCategoryModal({
                parentNodeId: selectedNodeId,
                parentNode: parentNode,
                onCreated: function(newId) {
                    $tree.jstree('refresh');
                    setTimeout(function() {
                        $tree.jstree('open_node', selectedNodeId);
                        $tree.jstree('select_node', newId);
                        selectedNodeId = newId;
                        loadCategory(newId);
                    }, 500);
                },
                onError: function(msg) {
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: msg }); else alert(msg);
                    $tree.jstree('refresh');
                }
            });
        });
    }

    var btnCollapse = document.getElementById('btn-collapse');
    var btnExpand = document.getElementById('btn-expand');
    if (btnCollapse) btnCollapse.addEventListener('click', function() { $tree.jstree('close_all'); });
    if (btnExpand) btnExpand.addEventListener('click', function() { $tree.jstree('open_all'); });

    document.getElementById('btn-export-tree')?.addEventListener('click', function(e) {
        e.preventDefault();
        if (!exportTreeUrl) return;
        var storeId = getStoreId();
        var url = exportTreeUrl + (storeId ? '?store_id=' + storeId : '');
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
                var a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'categories-export.json';
                a.click();
                URL.revokeObjectURL(a.href);
            });
    });

    var importModal = document.getElementById('import-tree-modal');
    var importTextarea = document.getElementById('import-tree-json');
    var importError = document.getElementById('import-tree-error');
    document.getElementById('btn-import-tree')?.addEventListener('click', function(e) {
        e.preventDefault();
        if (importModal && importTextarea) {
            importTextarea.value = '';
            if (importError) importError.textContent = '';
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) new bootstrap.Modal(importModal).show();
        }
    });
    document.getElementById('import-tree-confirm')?.addEventListener('click', function() {
        var json = (importTextarea && importTextarea.value) || '';
        var tree;
        try {
            tree = JSON.parse(json);
        } catch (e) {
            if (importError) importError.textContent = 'Invalid JSON';
            return;
        }
        if (!Array.isArray(tree)) {
            if (importError) importError.textContent = 'Expected JSON array';
            return;
        }
        var storeId = getStoreId();
        fetch(importTreeUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ tree: tree, parent_id: null, store_id: storeId || null, _token: csrf })
        })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (d.imported && bootstrap.Modal) {
                    bootstrap.Modal.getInstance(importModal).hide();
                    $tree.jstree('refresh');
                }
            });
    });

    /* --- Import CSV modal --- */
    function escapeHtml(s) { return (typeof CatalogUtils !== 'undefined' && CatalogUtils.escapeHtml) ? CatalogUtils.escapeHtml(s) : String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
    var importCsvModal = document.getElementById('import-csv-modal');
    var importCsvFile = document.getElementById('import-csv-file');
    var importCsvMappingSection = document.getElementById('import-csv-mapping-section');
    var importCsvMappingRows = document.getElementById('import-csv-mapping-rows');
    var importCsvError = document.getElementById('import-csv-error');
    var importCsvConfirm = document.getElementById('import-csv-confirm');
    var csvHeaders = [];
    var csvFileForImport = null;

    document.getElementById('btn-import-csv')?.addEventListener('click', function(e) {
        e.preventDefault();
        if (importCsvModal) {
            csvHeaders = [];
            csvFileForImport = null;
            if (importCsvFile) importCsvFile.value = '';
            if (importCsvMappingSection) importCsvMappingSection.classList.add('d-none');
            if (importCsvMappingRows) importCsvMappingRows.innerHTML = '';
            if (importCsvError) importCsvError.textContent = '';
            if (importCsvConfirm) importCsvConfirm.disabled = true;
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) new bootstrap.Modal(importCsvModal).show();
        }
    });

    var standardFieldOptions = [
        { v: 'skip', l: t.skip || 'Skip' },
        { v: 'name', l: 'name' },
        { v: 'slug', l: 'slug' },
        { v: 'parent_path', l: t.parentPath || 'parent_path' },
        { v: 'enabled', l: 'enabled' },
        { v: 'include_in_menu', l: t.includeInMenu || 'include_in_menu' }
    ];

    importCsvFile?.addEventListener('change', function() {
        var file = this.files && this.files[0];
        csvFileForImport = null;
        csvHeaders = [];
        if (importCsvMappingSection) importCsvMappingSection.classList.add('d-none');
        if (importCsvMappingRows) importCsvMappingRows.innerHTML = '';
        if (importCsvError) importCsvError.textContent = '';
        if (importCsvConfirm) importCsvConfirm.disabled = true;
        if (!file || !importCsvPreviewUrl) return;
        var fd = new FormData();
        fd.append('file', file);
        fd.append('_token', csrf);
        fetch(importCsvPreviewUrl, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (d.error) { if (importCsvError) importCsvError.textContent = d.error; return; }
                csvHeaders = d.headers || [];
                csvFileForImport = file;
                if (importCsvMappingRows && csvHeaders.length) {
                    var tbl = document.createElement('table');
                    tbl.className = 'table table-sm';
                    var tbody = document.createElement('tbody');
                    csvHeaders.forEach(function(h) {
                        var tr = document.createElement('tr');
                        tr.innerHTML = '<td class="text-nowrap"><code>' + escapeHtml(h || '(empty)') + '</code></td><td><select class="form-select form-select-sm import-csv-map">' +
                            standardFieldOptions.map(function(o) { return '<option value="' + escapeHtml(o.v) + '">' + escapeHtml(o.l) + '</option>'; }).join('') +
                            '<option value="__custom__">' + (t.customField || 'Custom field') + '</option></select>' +
                            '<input type="text" class="form-control form-control-sm import-csv-custom-code d-none mt-1" placeholder="attribute_code" data-header="' + escapeHtml(h) + '">' +
                            '</td>';
                        tbody.appendChild(tr);
                        var sel = tr.querySelector('.import-csv-map');
                        var codeInp = tr.querySelector('.import-csv-custom-code');
                        sel.addEventListener('change', function() {
                            if (codeInp) codeInp.classList.toggle('d-none', this.value !== '__custom__');
                        });
                    });
                    tbl.appendChild(tbody);
                    importCsvMappingRows.innerHTML = '';
                    importCsvMappingRows.appendChild(tbl);
                    if (importCsvMappingSection) importCsvMappingSection.classList.remove('d-none');
                    if (importCsvConfirm) importCsvConfirm.disabled = false;
                }
            })
            .catch(function() { if (importCsvError) importCsvError.textContent = 'Failed to read file'; });
    });

    importCsvConfirm?.addEventListener('click', function() {
        if (!csvFileForImport || !importCsvUrl || !importCsvMappingRows) return;
        var mappings = {};
        importCsvMappingRows.querySelectorAll('tr').forEach(function(tr, idx) {
            var header = csvHeaders[idx];
            if (header == null) return;
            var sel = tr.querySelector('.import-csv-map');
            var codeInp = tr.querySelector('.import-csv-custom-code');
            var val = sel ? sel.value : 'skip';
            if (val === '__custom__' && codeInp) {
                var code = (codeInp.value || '').trim();
                val = code ? 'custom:' + code : 'skip';
            }
            mappings[header] = val;
        });
        var fd = new FormData();
        fd.append('file', csvFileForImport);
        fd.append('mappings', JSON.stringify(mappings));
        var storeId = getStoreId();
        if (storeId) fd.append('store_id', storeId);
        var selectedNode = $tree && $tree.jstree('get_selected', true)[0];
        if (selectedNode && selectedNode.id && selectedNode.id !== '#') fd.append('parent_id', selectedNode.id);
        fd.append('_token', csrf);
        importCsvConfirm.disabled = true;
        fetch(importCsvUrl, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (d.error) {
                    if (importCsvError) importCsvError.textContent = d.error;
                    if (importCsvConfirm) importCsvConfirm.disabled = false;
                    return;
                }
                if (bootstrap.Modal && importCsvModal) bootstrap.Modal.getInstance(importCsvModal).hide();
                var msg = (t.importCsvSuccess || 'Import completed. Created :count categories.').replace(':count', d.created || 0);
                if (typeof showToast === 'function') showToast(msg, 'success'); else if (typeof Swal !== 'undefined') Swal.fire({ icon: 'success', title: msg });
                if ($tree) $tree.jstree('refresh');
            })
            .catch(function() {
                if (importCsvError) importCsvError.textContent = 'Import failed';
                if (importCsvConfirm) importCsvConfirm.disabled = false;
            });
    });

    /* --- Slug suggest + check --- */
    var suggestSlugTimeout = null;
    var suggestSlugInFlight = null;

    function fetchSuggestSlug(parentId, name, storeId, excludeId, cb) {
        if (suggestSlugInFlight) suggestSlugInFlight.abort();
        suggestSlugInFlight = new AbortController();
        var url = suggestSlugUrl + '?name=' + encodeURIComponent(name) + '&store_id=' + encodeURIComponent(storeId);
        if (parentId) url += '&parent_id=' + encodeURIComponent(parentId);
        if (excludeId) url += '&exclude_category_id=' + encodeURIComponent(excludeId);
        fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            signal: suggestSlugInFlight.signal
        })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                suggestSlugInFlight = null;
                if (cb) cb(d.slug || slugify(name));
            })
            .catch(function(err) {
                suggestSlugInFlight = null;
                if (err.name !== 'AbortError' && cb) cb(slugify(name));
            });
    }

    var nameInput = document.getElementById('name');
    if (nameInput) {
        nameInput.addEventListener('input', function() {
            var slugInp = document.getElementById('slug');
            if (!slugManuallyEdited && !slugAlreadySaved && slugInp) {
                var parentId = document.getElementById('form-parent-id');
                parentId = parentId ? parentId.value : '';
                var storeId = getStoreIdForSlugCheck();
                var nameVal = (this.value || '').trim();
                if (storeId && nameVal) {
                    if (suggestSlugTimeout) clearTimeout(suggestSlugTimeout);
                    suggestSlugTimeout = setTimeout(function() {
                        var excludeId = document.getElementById('category-id');
                        excludeId = excludeId ? excludeId.value : '';
                        fetchSuggestSlug(parentId || null, nameVal, storeId, excludeId || null, function(suggested) {
                            if (!slugManuallyEdited && !slugAlreadySaved && slugInp) slugInp.value = suggested;
                            clearSlugFeedback();
                            debouncedSlugCheck();
                        });
                    }, 200);
                } else {
                    slugInp.value = slugify(this.value);
                    clearSlugFeedback();
                    debouncedSlugCheck();
                }
            }
        });
    }

    var slugInput = document.getElementById('slug');
    if (slugInput) {
        slugInput.addEventListener('input', function() {
            slugManuallyEdited = true;
            clearSlugFeedback();
            debouncedSlugCheck();
            var urlDisplay = document.getElementById('category-url-display');
            var urlText = document.getElementById('category-url-text');
            if (urlDisplay && urlText) {
                var v = (this.value || '').trim();
                if (v) {
                    urlDisplay.classList.remove('d-none');
                    urlText.textContent = '/' + v;
                } else {
                    urlDisplay.classList.add('d-none');
                }
            }
        });
        slugInput.addEventListener('blur', function() {
            if (slugCheckTimeout) clearTimeout(slugCheckTimeout);
            slugCheckTimeout = null;
            checkSlugAvailability();
        });
    }

    var btnSaveScope = document.getElementById('btn-save-scope');
    if (btnSaveScope) {
        btnSaveScope.addEventListener('click', function() {
            var form = document.getElementById('category-form');
            if (!form || form.classList.contains('d-none')) return;
            if (typeof form.requestSubmit === 'function') form.requestSubmit();
            else {
                var sb = form.querySelector('button[type="submit"]');
                if (sb && !sb.disabled) sb.click();
            }
        });
    }

    var btnPreviewCategory = document.getElementById('btn-preview-category');
    if (btnPreviewCategory) {
        btnPreviewCategory.addEventListener('click', function() {
            if (currentPreviewUrl) window.open(currentPreviewUrl, '_blank', 'noopener');
        });
    }

    var categoryFormEl = document.getElementById('category-form');
    if (categoryFormEl) {
        categoryFormEl.addEventListener('submit', function(e) {
            e.preventDefault();
            var btn = this.querySelector('button[type="submit"]');
            if (btn && btn.disabled) return;
            var slugInp = document.getElementById('slug');
            var storeId = getStoreIdForSlugCheck();
            if (storeId && slugInp && slugInp.value && slugInp.value.trim() && slugLastAvailable === false) {
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: t.saveError || 'Error', text: t.slugTaken || 'Slug taken' });
                else alert(t.slugTaken || 'Slug taken');
                return;
            }
            var newSlug = slugInp && slugInp.value ? slugInp.value.trim() : '';
            var slugChanged = originalSlug !== null && newSlug !== '' && newSlug !== originalSlug;
            var doSubmit = function(createRedirect) {
                if (btn) btn.disabled = true;
                setContentLoading(true, t.saving || 'Saving...');
                document.getElementById('form-store-id').value = getStoreId();
                document.getElementById('create-redirect').value = createRedirect ? '1' : '0';
                if (typeof syncDescriptionEditorsToForm === 'function') syncDescriptionEditorsToForm();
                var id = document.getElementById('category-id').value;
                var url = id ? categoriesBaseUrl + '/' + id : storeUrl;
                var formData = new FormData(document.getElementById('category-form'));
                if (id) formData.set('_method', 'PUT');
                var customAttrs = {};
                document.querySelectorAll('.custom-field-row').forEach(function(row) {
                    var codeInp = row.querySelector('.custom-field-code');
                    var valueInp = row.querySelector('.custom-field-value');
                    if (codeInp && valueInp) {
                        var code = (codeInp.value || '').trim();
                        if (code) customAttrs[code] = valueInp.value != null ? String(valueInp.value) : '';
                    }
                });
                Object.keys(customAttrs).forEach(function(code) {
                    formData.set('custom_attributes[' + code + ']', customAttrs[code]);
                });
                var faqItems = [];
                document.querySelectorAll('.faq-item-row').forEach(function(row) {
                    var qInp = row.querySelector('.faq-question');
                    var aInp = row.querySelector('.faq-answer');
                    var q = qInp ? qInp.value.trim() : '';
                    var a = aInp ? aInp.value.trim() : '';
                    if (q || a) faqItems.push({ question: q, answer: a });
                });
                faqItems.forEach(function(item, i) {
                    formData.set('faq_items[' + i + '][question]', item.question);
                    formData.set('faq_items[' + i + '][answer]', item.answer);
                });
                var galleryInput = document.getElementById('gallery_media_ids');
                formData.delete('gallery_media_ids');
                if (galleryInput && galleryInput.value) {
                    var galleryIds = (galleryInput.value || '').split(/[,\s]+/).map(function(x) { return parseInt(x, 10); }).filter(function(x) { return !isNaN(x) && x > 0; });
                    galleryIds.forEach(function(id, i) { formData.set('gallery_media_ids[' + i + ']', id); });
                }
                featuredProductsList.forEach(function(p, i) {
                    formData.set('featured_product_ids[' + i + ']', p.id);
                });
                fetch(url, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                    .then(function(r) { return r.json().then(function(d) { return { ok: r.ok, status: r.status, data: d }; }); })
                    .then(function(res) {
                        var isSuccess = res.ok && res.data && (res.data.saved || res.data.id);
                        if (isSuccess) {
                            var slugVal = document.getElementById('slug');
                            slugVal = slugVal ? slugVal.value.trim() : '';
                            if (slugVal) { slugAlreadySaved = true; originalSlug = slugVal; }
                            var successMsg = t.saved || 'Saved';
                            if (res.data.redirect_created && res.data.redirect_from && res.data.redirect_to) {
                                successMsg = (t.saved || 'Saved') + '\n' + (t.redirectCreated || 'Redirect created')
                                    .replace('{from}', res.data.redirect_from).replace('{to}', res.data.redirect_to);
                            } else if (slugChanged && !res.data.redirect_created) {
                                successMsg = t.savedNoRedirect || 'Saved (no redirect)';
                            }
                            showSuccessToast(successMsg);
                            if (res.data.sitemap_tip && typeof window.showSitemapTip === 'function') window.showSitemapTip();
                            if (slugVal && storefrontUrlTemplate) {
                                currentPreviewUrl = storefrontUrlTemplate.replace('__PATH__', slugVal);
                                var bp = document.getElementById('btn-preview-category');
                                if (bp) bp.disabled = false;
                            }
                            $tree.jstree('refresh');
                        } else if (res.data && res.data.errors) {
                            var msg = Object.values(res.data.errors).flat().join(' ');
                            if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: t.saveError || 'Error', text: msg });
                            else alert(msg);
                        } else if (res.data && res.data.message) {
                            if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: res.data.message });
                            else alert(res.data.message);
                        } else {
                            var errMsg = (res.data && res.data.error) || (t.saveError || 'Error');
                            if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: errMsg });
                            else alert(errMsg);
                        }
                    })
                    .catch(function(err) {
                        console.error('Save error:', err);
                        if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: t.saveError || 'Error', text: err.message || '' });
                        else alert(t.saveError || 'Error');
                    })
                    .finally(function() {
                        setContentLoading(false);
                        var b = document.getElementById('category-form');
                        b = b ? b.querySelector('button[type="submit"]') : null;
                        if (b) b.disabled = false;
                    });
            };
            if (slugChanged && storeId && typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'question',
                    title: t.redirectConfirmTitle || 'Create redirect?',
                    html: '<p>' + (t.redirectConfirmText || 'Old URL will redirect to new.') + '</p><p class="mt-3"><strong>' + (t.redirectFrom || 'From') + ':</strong> /' + (originalSlug || '').replace(/</g, '&lt;') + '</p><p><strong>' + (t.redirectTo || 'To') + ':</strong> /' + (newSlug || '').replace(/</g, '&lt;') + '</p>',
                    showCancelButton: true,
                    confirmButtonText: t.redirectYes || 'Yes',
                    cancelButtonText: t.redirectNo || 'No'
                }).then(function(result) {
                    if (result.isConfirmed) doSubmit(true);
                    else if (result.dismiss === Swal.DismissReason.cancel) doSubmit(false);
                });
                return;
            }
            if (slugChanged && storeId && typeof Swal === 'undefined') {
                if (confirm((t.redirectConfirmText || 'Create redirect?') + '\n\n/' + (t.redirectFrom || 'From') + ': ' + (originalSlug || '') + '\n/' + (t.redirectTo || 'To') + ': ' + (newSlug || ''))) {
                    doSubmit(true);
                } else {
                    doSubmit(false);
                }
                return;
            }
            doSubmit(true);
        });
    }

    var UNDO_DELAY_MS = (typeof CatalogUtils !== 'undefined' && CatalogUtils.UNDO_DELAY_MS) ? CatalogUtils.UNDO_DELAY_MS : 5000;

    function showSuccessToast(message) {
        var container = document.getElementById('category-toast-container');
        if (!container) return;
        var toastEl = document.createElement('div');
        toastEl.className = 'toast align-items-center text-bg-success border-0';
        toastEl.setAttribute('role', 'alert');
        toastEl.innerHTML = '<div class="d-flex"><div class="toast-body">' + (message || t.saved || 'Saved') + '</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>';
        container.appendChild(toastEl);
        var bsToast = typeof bootstrap !== 'undefined' && bootstrap.Toast ? new bootstrap.Toast(toastEl, { delay: 2500 }) : null;
        if (bsToast) bsToast.show();
        toastEl.addEventListener('hidden.bs.toast', function() { toastEl.remove(); });
    }

    function handleFetchError(err, fallbackMsg) {
        var msg = fallbackMsg || t.saveError || 'Error';
        if (err && typeof err === 'object' && err.message) msg = String(err.message);
        else if (err && typeof err === 'string') msg = err;
        showErrorToast(msg);
    }

    function showErrorToast(message) {
        var container = document.getElementById('category-toast-container');
        if (!container) return;
        var toastEl = document.createElement('div');
        toastEl.className = 'toast align-items-center text-bg-danger border-0';
        toastEl.setAttribute('role', 'alert');
        toastEl.innerHTML = '<div class="d-flex"><div class="toast-body">' + (message || t.saveError || 'Error') + '</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>';
        container.appendChild(toastEl);
        var bsToast = typeof bootstrap !== 'undefined' && bootstrap.Toast ? new bootstrap.Toast(toastEl, { delay: 4000 }) : null;
        if (bsToast) bsToast.show();
        toastEl.addEventListener('hidden.bs.toast', function() { toastEl.remove(); });
    }

    function openNewCategoryModal(opts) {
        opts = opts || {};
        var parentNodeId = opts.parentNodeId;
        var parentNode = opts.parentNode;
        var onCreated = opts.onCreated || function() {};
        var onError = opts.onError || function() {};
        var modalEl = document.getElementById('new-category-modal');
        var inputEl = document.getElementById('new-category-name-input');
        var errorEl = document.getElementById('new-category-name-error');
        var confirmBtn = document.getElementById('new-category-confirm');
        if (!modalEl || !inputEl) return;
        inputEl.value = '';
        if (errorEl) { errorEl.textContent = ''; errorEl.classList.add('d-none'); inputEl.classList.remove('is-invalid'); }
        var bsModal = typeof bootstrap !== 'undefined' && bootstrap.Modal ? new bootstrap.Modal(modalEl) : null;
        if (bsModal) bsModal.show();
        inputEl.focus();
        function doCreate() {
            var name = (inputEl.value || '').trim();
            if (!name) {
                if (errorEl) { errorEl.textContent = t.enterCategoryName || 'Enter category name'; errorEl.classList.remove('d-none'); inputEl.classList.add('is-invalid'); }
                return;
            }
            var parentId = parentNodeId === '#' ? null : parentNodeId;
            var fd = new FormData();
            fd.append('name', name);
            fd.append('_token', csrf);
            if (parentId) fd.append('parent_id', parentId);
            var storeId = getStoreId();
            if (storeId) fd.append('store_id', storeId);
            if (confirmBtn) confirmBtn.disabled = true;
            fetch(storeUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            })
                .then(function(r) { return r.text().then(function(txt) { var d; try { d = JSON.parse(txt); } catch (e) { d = {}; } return { ok: r.ok, data: d }; }); })
                .then(function(res) {
                    if (confirmBtn) confirmBtn.disabled = false;
                    if (bsModal) bsModal.hide();
                    if (res.ok && res.data && res.data.id) {
                        if (res.data.sitemap_tip && typeof window.showSitemapTip === 'function') window.showSitemapTip();
                        onCreated(String(res.data.id));
                    } else {
                        var msg = res.data && res.data.errors ? Object.values(res.data.errors).flat().join(' ') : (res.data && res.data.message) || (t.saveError || 'Error');
                        onError(msg);
                    }
                })
                .catch(function() {
                    if (confirmBtn) confirmBtn.disabled = false;
                    if (bsModal) bsModal.hide();
                    onError(t.saveError || 'Error');
                });
        }
        confirmBtn.onclick = doCreate;
        inputEl.onkeydown = function(e) {
            if (e.key === 'Enter') { e.preventDefault(); doCreate(); }
        };
    }
    function showDeleteUndoToast(categoryId) {
        if (!restoreUrl) return;
        var container = document.getElementById('category-toast-container');
        if (!container) return;
        var toastId = 'toast-delete-undo-' + categoryId;
        var toastEl = document.createElement('div');
        toastEl.className = 'toast align-items-center text-bg-secondary border-0';
        toastEl.id = toastId;
        toastEl.setAttribute('role', 'alert');
        toastEl.innerHTML = '<div class="d-flex"><div class="toast-body">' + (t.deleteSuccess || 'Deleted') + '</div><div class="btn-group p-2"><button type="button" class="btn btn-sm btn-light" id="toast-undo-btn">' + (t.deleteUndo || 'Undo') + '</button><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div></div>';
        container.appendChild(toastEl);
        var bsToast = typeof bootstrap !== 'undefined' && bootstrap.Toast ? new bootstrap.Toast(toastEl, { delay: UNDO_DELAY_MS }) : null;
        var undoBtn = toastEl.querySelector('#toast-undo-btn');
        var undone = false;
        function cleanup() {
            toastEl.remove();
        }
        function doUndo() {
            if (undone) return;
            undone = true;
            if (bsToast) bsToast.dispose();
            fetch(restoreUrl.replace('__ID__', String(categoryId)), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ _token: csrf })
            })
                .then(function(r) { return r.json(); })
                .then(function(d) {
                    if (d.restored && d.id) {
                        $tree.jstree('refresh');
                        setTimeout(function() { $tree.jstree('select_node', String(d.id)); loadCategory(String(d.id)); }, 400);
                        showSuccessToast(t.restoreSuccess || 'Restored');
                    }
                });
            cleanup();
        }
        undoBtn.addEventListener('click', doUndo);
        toastEl.addEventListener('hidden.bs.toast', cleanup);
        if (bsToast) bsToast.show();
    }

    function deleteWithUndo(categoryId) {
        var storeId = getStoreId();
        var url = categoriesBaseUrl + '/' + categoryId + (storeId ? '?store_id=' + storeId : '');
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var productsCount = (data.products_count != null) ? parseInt(data.products_count, 10) : 0;
                var childrenCount = (data.children_count != null) ? parseInt(data.children_count, 10) : 0;
                if (productsCount > 0) {
                    var msg = (t.cannotDeleteHasProducts || 'Cannot delete. Category has :count product(s).').replace(':count', productsCount);
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: msg });
                    else alert(msg);
                    return;
                }
                var doDelete = function() {
                    setContentLoading(true, t.deleting || 'Deleting...');
                    var fd = new FormData();
                    fd.append('_method', 'DELETE');
                    fd.append('_token', csrf);
                    fetch(categoriesBaseUrl + '/' + categoryId, {
                        method: 'POST',
                        body: fd,
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    })
                        .then(function(r) { return r.json(); })
                        .then(function(d) {
                            setContentLoading(false);
                            if (d.deleted) {
                                showForm(false);
                                selectedNodeId = null;
                                $tree.jstree('refresh');
                                showDeleteUndoToast(categoryId);
                            } else if (d.error) {
                                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: d.error });
                                else alert(d.error);
                            }
                        })
                        .catch(function(err) {
                            setContentLoading(false);
                            var errMsg = t.saveError || 'Error';
                            if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: errMsg, text: err.message || '' });
                            else alert(errMsg);
                        });
                };
                var confirmMsg = childrenCount > 0
                    ? (t.deleteConfirmSubcategories || 'This category has :count subcategories. Continue?').replace(':count', childrenCount)
                    : (t.deleteConfirm || 'Are you sure you want to delete this category?');
                var confirmBtn = t.contextDelete || 'Delete';
                var cancelBtn = t.cancel || 'Cancel';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: confirmMsg,
                        showCancelButton: true,
                        confirmButtonText: confirmBtn,
                        cancelButtonText: cancelBtn,
                        confirmButtonColor: '#d33'
                    }).then(function(r) {
                        if (r.isConfirmed) doDelete();
                    });
                } else if (confirm(confirmMsg)) {
                    doDelete();
                }
            })
            .catch(function(err) {
                var msg = t.saveError || 'Error';
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: msg, text: err.message || '' });
                else alert(msg);
            });
    }
    var btnDeleteCategory = document.getElementById('btn-delete-category');
    if (btnDeleteCategory) {
        btnDeleteCategory.addEventListener('click', function() {
            var id = document.getElementById('category-id').value;
            if (id) deleteWithUndo(id);
        });
    }

    var imageZone = document.getElementById('category-image-zone');
    var imageInput = document.getElementById('category-image-input');
    if (imageZone) {
        imageZone.addEventListener('click', function() { if (imageInput) imageInput.click(); });
        imageZone.addEventListener('dragover', function(e) { e.preventDefault(); this.style.borderColor = 'var(--bs-primary)'; });
        imageZone.addEventListener('dragleave', function(e) { this.style.borderColor = ''; });
        imageZone.addEventListener('drop', function(e) {
            e.preventDefault();
            this.style.borderColor = '';
            var files = e.dataTransfer && e.dataTransfer.files;
            if (files && files[0] && files[0].type.startsWith('image/')) uploadCategoryImage(files[0]);
        });
    }
    if (imageInput) {
        imageInput.addEventListener('change', function() {
            var f = this.files && this.files[0];
            if (f) uploadCategoryImage(f);
            this.value = '';
        });
    }

    var btnRemoveImage = document.getElementById('btn-remove-image');
    if (btnRemoveImage) {
        btnRemoveImage.addEventListener('click', function() {
            updateCategoryImageUI(null);
            var mid = document.getElementById('image-media-id');
            var ri = document.getElementById('remove-image');
            if (mid) mid.value = '';
            if (ri) ri.value = '1';
        });
    }

    document.getElementById('btn-image-select-gallery')?.addEventListener('click', function() {
        if (typeof MediaPicker === 'undefined' || !MediaPicker.open) return;
        MediaPicker.open({
            onSelect: function(item) {
                if (item && item.id) {
                    var mid = document.getElementById('image-media-id');
                    var ri = document.getElementById('remove-image');
                    if (mid) mid.value = item.id;
                    if (ri) ri.value = '0';
                    var url = item.url || '';
                    if (url && !url.startsWith('http')) {
                        url = window.location.origin + (url.startsWith('/') ? url : '/' + url);
                    }
                    updateCategoryImageUI(url || null);
                }
            }
        });
    });

    /* --- Product picker modal --- */
    var productPickerModal = document.getElementById('category-product-picker-modal');
    var productSearchInput = document.getElementById('category-product-search-input');
    var productSearchResults = document.getElementById('category-product-search-results');
    var productPickerConfirm = document.getElementById('category-product-picker-confirm');
    var productSearchTimeout = null;
    var currentProductIds = [];

    function openProductPickerModal(mode) {
        productPickerMode = mode || 'products';
        var cid = document.getElementById('category-id').value;
        if (!cid || !productsSearchUrl || !productPickerModal) return;
        currentProductIds = productPickerMode === 'featured' ? featuredProductsList.map(function(p) { return String(p.id); }) : allProductsInCategory.map(function(p) { return String(p.id); });
        if (productSearchInput) productSearchInput.value = '';
        if (productSearchResults) productSearchResults.innerHTML = '<p class="text-muted small mb-0">' + (t.search_products_hint || 'Type to search products.') + '</p>';
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            var modal = new bootstrap.Modal(productPickerModal);
            modal.show();
            setTimeout(function() { if (productSearchInput) { productSearchInput.focus(); searchProductsForCategory(''); } }, 300);
        }
    }

    var productPickerPage = 1;

    function searchProductsForCategory(query, page) {
        if (!productsSearchUrl || !productSearchResults) return;
        page = page || 1;
        productPickerPage = page;
        var url = productsSearchUrl + '?search=' + encodeURIComponent(query || '') + '&page=' + page + '&per_page=20';
        if (currentProductIds && currentProductIds.length) url += '&exclude_ids=' + encodeURIComponent(currentProductIds.join(','));
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!productSearchResults) return;
                var products = Array.isArray(data) ? data : (data.products || []);
                var total = data.total != null ? data.total : products.length;
                if (products.length === 0) {
                    productSearchResults.innerHTML = '<p class="text-muted small mb-0">' + (t.search_products_hint || 'No products found.') + '</p>';
                    return;
                }
                var html = products.map(function(p) {
                    var priceStr = (p.price != null) ? (typeof p.price === 'number' ? p.price.toFixed(2) : p.price) : '';
                    return '<div class="form-check"><input class="form-check-input product-picker-checkbox" type="checkbox" value="' + p.id + '" id="pp_' + p.id + '">' +
                        '<label class="form-check-label" for="pp_' + p.id + '">' + (p.name || '-') + (p.sku ? ' (' + p.sku + ')' : '') + (priceStr ? ' - ' + priceStr : '') + '</label></div>';
                }).join('');
                var totalPages = Math.ceil(total / 20);
                if (totalPages > 1) {
                    html += '<div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top" id="product-picker-pagination">';
                    html += '<small class="text-muted">' + (page * 20 - 19) + '-' + Math.min(page * 20, total) + ' / ' + total + '</small>';
                    html += '<div>';
                    if (page > 1) html += '<button type="button" class="btn btn-sm btn-light me-1 product-picker-prev">←</button>';
                    if (page < totalPages) html += '<button type="button" class="btn btn-sm btn-light product-picker-next">→</button>';
                    html += '</div></div>';
                }
                productSearchResults.innerHTML = html;
                productSearchResults.querySelector('.product-picker-prev')?.addEventListener('click', function() { searchProductsForCategory(productSearchInput?.value || '', page - 1); });
                productSearchResults.querySelector('.product-picker-next')?.addEventListener('click', function() { searchProductsForCategory(productSearchInput?.value || '', page + 1); });
            })
            .catch(function() { if (productSearchResults) productSearchResults.innerHTML = '<p class="text-danger small">Error loading products.</p>'; });
    }

    if (productSearchInput) {
        productSearchInput.addEventListener('input', function() {
            if (productSearchTimeout) clearTimeout(productSearchTimeout);
            productSearchTimeout = setTimeout(function() { searchProductsForCategory(productSearchInput.value, 1); }, 200);
        });
    }
    if (productPickerConfirm) {
        productPickerConfirm.addEventListener('click', function() {
            var checked = productPickerModal.querySelectorAll('.product-picker-checkbox:checked');
            if (!checked.length) return;
            var ids = Array.from(checked).map(function(cb) { return cb.value; });
            if (productPickerMode === 'featured') {
                Array.from(checked).forEach(function(cb) {
                    var pid = cb.value;
                    if (featuredProductsList.some(function(p) { return String(p.id) === String(pid); })) return;
                    var label = cb.closest('.form-check')?.querySelector('label');
                    var txt = label ? label.textContent.trim() : 'ID ' + pid;
                    featuredProductsList.push({ id: parseInt(pid, 10), name: txt, sku: '' });
                });
                renderFeaturedProducts(featuredProductsList, featuredProductsList.map(function(x) { return x.id; }));
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) { var m = bootstrap.Modal.getInstance(productPickerModal); if (m) m.hide(); }
                return;
            }
            var cid = document.getElementById('category-id').value;
            if (!cid) return;
            var done = 0;
            productPickerConfirm.disabled = true;
            ids.forEach(function(pid) {
                fetch(categoriesBaseUrl + '/' + cid + '/products', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ product_id: pid, _token: csrf })
                })
                    .then(function(r) { return r.json(); })
                    .then(function(d) {
                        done++;
                        if (done === ids.length) {
                            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                                var m = bootstrap.Modal.getInstance(productPickerModal);
                                if (m) m.hide();
                            }
                            loadCategory(cid);
                            productPickerConfirm.disabled = false;
                        }
                    })
                    .catch(function() { done++; if (done === ids.length) productPickerConfirm.disabled = false; });
            });
        });
    }

    var btnAddProduct = document.getElementById('btn-add-product');
    if (btnAddProduct) {
        btnAddProduct.addEventListener('click', function() { openProductPickerModal('products'); });
    }

    /* --- Keyboard shortcuts: Ctrl+S save, Delete for delete --- */
    document.addEventListener('keydown', function(e) {
        if (e.key === 's' && (e.ctrlKey || e.metaKey)) {
            e.preventDefault();
            var form = document.getElementById('category-form');
            if (form && !form.classList.contains('d-none')) {
                var btn = form.querySelector('button[type="submit"]');
                if (btn && !btn.disabled && typeof form.requestSubmit === 'function') form.requestSubmit();
                else if (btn && !btn.disabled) btn.click();
            }
        } else if (e.key === 'Delete') {
            var active = document.activeElement;
            var isInput = active && (active.tagName === 'INPUT' || active.tagName === 'TEXTAREA');
            if (isInput) return;
            var form = document.getElementById('category-form');
            var btnDel = document.getElementById('btn-delete-category');
            if (form && !form.classList.contains('d-none') && btnDel && btnDel.style.display !== 'none') {
                e.preventDefault();
                btnDel.click();
            }
        }
    });

    var productsListSearch = document.getElementById('products-list-search');
    if (productsListSearch) {
        var productsSearchTimeout;
        productsListSearch.addEventListener('input', function() {
            productsSearchFilter = this.value || '';
            clearTimeout(productsSearchTimeout);
            productsSearchTimeout = setTimeout(function() {
                var cid = document.getElementById('category-id').value;
                if (cid) {
                    loadProductsPage(cid, 1, true);
                } else {
                    allProductsInCategory = [];
                    productsTotal = 0;
                    productsLastPage = 1;
                    renderProductsPage();
                }
            }, 300);
        });
    }
    document.getElementById('products-pagination-nav')?.addEventListener('click', function(e) {
        var a = e.target.closest('a.page-link[data-page]');
        if (!a) return;
        e.preventDefault();
        productsPage = parseInt(a.dataset.page, 10) || 1;
        renderProductsPage();
    });

    // Featured snippet length checker: event delegation so typing is counted even if Content accordion was collapsed when category loaded
    var formForSnippet = document.getElementById('category-form');
    if (formForSnippet) {
        formForSnippet.addEventListener('input', function(e) {
            if (e.target && e.target.id === 'featured_snippet_paragraph') updateFeaturedSnippetLengthChecker();
        });
        formForSnippet.addEventListener('keyup', function(e) {
            if (e.target && e.target.id === 'featured_snippet_paragraph') updateFeaturedSnippetLengthChecker();
        });
    }
    } /* end init() */

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
