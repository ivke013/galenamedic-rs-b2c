/**
 * Catalog Module - Brand Create/Edit Form
 * ========================================
 * Slug check, Summernote init, logo upload (file from computer), delete with confirmation, AJAX submit (edit).
 * Requires: jQuery, Summernote.
 * Config: window.CatalogBrandFormConfig
 */
(function(window, document) {
    'use strict';

    var Config = window.CatalogBrandFormConfig || {};
    var Utils = window.CatalogUtils || {};
    var slugify = Utils.slugify ? function(s) { return Utils.slugify(s, 'brand'); } : (function() {
        var map = {'а':'a','б':'b','в':'v','г':'g','д':'d','ђ':'d','е':'e','ж':'z','з':'z','и':'i','ј':'j','к':'k','л':'l','љ':'l','м':'m','н':'n','њ':'n','о':'o','п':'p','р':'r','с':'s','т':'t','ћ':'c','у':'u','ф':'f','х':'h','ц':'c','ч':'c','џ':'d','ш':'s'};
        return function(s) {
            if (!s) return 'brand';
            return String(s).toLowerCase().replace(/[\u0400-\u04FF]/g, function(ch) { return map[ch] || ch; }).replace(/\s+/g, '-').replace(/[^\w\-]+/g, '').replace(/\-\-+/g, '-').replace(/^-+|-+$/g, '') || 'brand';
        };
    })();
    var debounce = Utils.debounce || function(fn, ms) {
        var t;
        return function() { var a = arguments, ctx = this; clearTimeout(t); t = setTimeout(function() { fn.apply(ctx, a); }, ms); };
    };

    var slugCheckTimeout = null;
    var slugCheckAbort = null;
    var slugLastAvailable = null;

    function clearSlugFeedback() {
        var inp = document.getElementById('brand-slug');
        var fb = document.getElementById('brand-slug-feedback');
        if (inp) inp.classList.remove('is-invalid', 'is-valid');
        if (fb) { fb.classList.add('d-none'); fb.textContent = ''; }
        slugLastAvailable = null;
    }

    function checkSlugAvailability() {
        var slugInp = document.getElementById('brand-slug');
        var slug = slugInp && slugInp.value ? slugInp.value.trim() : '';
        var fb = document.getElementById('brand-slug-feedback');
        if (!slug) { clearSlugFeedback(); return; }
        if (slugCheckAbort) slugCheckAbort.abort();
        slugCheckAbort = new AbortController();
        var url = (Config.urls && Config.urls.checkSlug) ? Config.urls.checkSlug + '?slug=' + encodeURIComponent(slug) : '';
        if (url && Config.brandId) url += '&exclude_brand_id=' + Config.brandId;
        if (!url) return;
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: slugCheckAbort.signal })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                slugCheckAbort = null;
                if (fb && slugInp) {
                    slugLastAvailable = !!data.available;
                    if (data.available) {
                        slugInp.classList.remove('is-invalid');
                        slugInp.classList.add('is-valid');
                        fb.className = 'valid-feedback';
                        fb.textContent = (Config.messages && Config.messages.slugAvailable) || 'Slug available';
                        fb.classList.remove('d-none');
                    } else {
                        slugInp.classList.remove('is-valid');
                        slugInp.classList.add('is-invalid');
                        fb.className = 'invalid-feedback';
                        fb.textContent = (Config.messages && Config.messages.slugTaken) || 'Slug taken';
                        fb.classList.remove('d-none');
                    }
                }
            })
            .catch(function(err) {
                slugCheckAbort = null;
                if (err.name !== 'AbortError') clearSlugFeedback();
            });
    }

    function debouncedSlugCheck() {
        if (slugCheckTimeout) clearTimeout(slugCheckTimeout);
        slugCheckTimeout = setTimeout(checkSlugAvailability, 300);
    }

    function init() {
        var formEl = document.getElementById('brand-form') || document.querySelector('form[action*="brands"]');
        var isEdit = !!(formEl && formEl.querySelector('input[name="_method"][value="PUT"]'));
        var brandId = formEl && (formEl.dataset && formEl.dataset.brandId) ? formEl.dataset.brandId : (isEdit && formEl && formEl.action ? (formEl.action.match(/brands\/(\d+)/) || [])[1] : '') || '';
        Config.brandId = Config.brandId || brandId;
        Config.isEdit = Config.isEdit !== undefined ? Config.isEdit : isEdit;

        var csrf = document.querySelector('meta[name="csrf-token"]');
        csrf = csrf ? csrf.content : '';

        if (!Config.isEdit && document.getElementById('brand-name-input')) {
            document.getElementById('brand-name-input').addEventListener('blur', function() {
                var slugInp = document.getElementById('brand-slug');
                if (slugInp && !slugInp.dataset.manuallyEdited && Config.urls && Config.urls.suggestSlug) {
                    var name = this.value && this.value.trim ? this.value.trim() : '';
                    if (name) {
                        fetch(Config.urls.suggestSlug + '?name=' + encodeURIComponent(name), { headers: { 'Accept': 'application/json' } })
                            .then(function(r) { return r.json(); })
                            .then(function(d) { if (d.slug && slugInp) { slugInp.value = d.slug; debouncedSlugCheck(); } });
                    }
                }
            });
        }
        if (document.getElementById('brand-slug')) {
            document.getElementById('brand-slug').addEventListener('input', function() {
                this.dataset.manuallyEdited = '1';
                debouncedSlugCheck();
            });
        }

        if (typeof window.$ !== 'undefined' && window.$.fn && window.$.fn.summernote) {
            window.$('#brand-description').summernote({ height: 200, toolbar: [['style',['bold','italic','underline']],['para',['ul','ol']],['insert',['link']]] });
        }

        var supplierEl = document.getElementById('brand-supplier-id');
        if (supplierEl && typeof window.$ !== 'undefined' && window.$.fn && window.$.fn.select2) {
            window.$(supplierEl).select2({
                placeholder: (Config.messages && Config.messages.selectSupplier) || '— Select supplier —',
                allowClear: true,
                width: '100%',
                minimumResultsForSearch: 0
            });
        }

        var zone = document.getElementById('brand-logo-zone');
        var input = document.getElementById('brand-logo-input');
        var preview = document.getElementById('brand-logo-preview');
        var placeholder = document.getElementById('brand-logo-placeholder');
        var btnRemove = document.getElementById('btn-remove-brand-logo');
        var removeInput = document.getElementById('brand-remove-image');

        if (zone && input) {
            zone.addEventListener('click', function(e) {
                if (!e.target.closest('#btn-remove-brand-logo')) input.click();
            });
            input.addEventListener('change', function() {
                var f = this.files[0];
                if (f) {
                    var r = new FileReader();
                    r.onload = function() { if (preview) preview.style.backgroundImage = 'url(' + r.result + ')'; };
                    r.readAsDataURL(f);
                    if (placeholder) placeholder.classList.add('d-none');
                    if (btnRemove) btnRemove.classList.remove('d-none');
                    if (removeInput) removeInput.value = '0';
                }
            });
        }
        if (btnRemove) {
            btnRemove.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var msg = (btnRemove.getAttribute('data-confirm') || 'Remove this image?').trim();
                var doRemove = function() {
                    if (preview) preview.style.backgroundImage = '';
                    if (placeholder) placeholder.classList.remove('d-none');
                    btnRemove.classList.add('d-none');
                    if (input) input.value = '';
                    if (removeInput) removeInput.value = '1';
                };
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'question',
                        title: msg,
                        showCancelButton: true,
                        confirmButtonText: (Config.messages && Config.messages.confirmRemoveYes) || 'Yes, remove',
                        cancelButtonText: (Config.messages && Config.messages.confirmRemoveNo) || 'Cancel'
                    }).then(function(result) {
                        if (result.isConfirmed) doRemove();
                    });
                } else if (confirm(msg)) {
                    doRemove();
                }
            });
        }

        if (Config.isEdit && Config.brandId) {
            var form = document.querySelector('form[action*="brands"]');
            var originalSlug = (document.getElementById('brand-slug') && document.getElementById('brand-slug').value) ? document.getElementById('brand-slug').value.trim() : '';
            var messages = Config.messages || {};

            form && form.addEventListener('submit', function(e) {
                e.preventDefault();
                var slugInp = document.getElementById('brand-slug');
                var newSlug = slugInp && slugInp.value ? slugInp.value.trim() : '';
                var slugChanged = originalSlug !== '' && newSlug !== '' && newSlug !== originalSlug;

                if (slugLastAvailable === false) {
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: messages.slugTaken || 'Slug taken' });
                    else alert(messages.slugTaken || 'Slug taken');
                    return;
                }

                var doSubmit = function(createRedirect) {
                    var redirectInput = document.getElementById('brand-create-redirect');
                    if (redirectInput) redirectInput.value = createRedirect ? '1' : '0';
                    if (typeof window.$ !== 'undefined' && window.$('#brand-description').data('summernote')) {
                        window.$('#brand-description').summernote('code', window.$('#brand-description').summernote('code'));
                    }
                    var btn = form.querySelector('button[type="submit"]');
                    if (btn) btn.disabled = true;
                    var fd = new FormData(form);
                    fd.set('_method', 'PUT');
                    fetch(form.action, {
                        method: 'POST',
                        body: fd,
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    }).then(function(r) { return r.json().then(function(d) { return { ok: r.ok, data: d }; }); })
                    .then(function(res) {
                        if (res.ok && res.data && res.data.saved) {
                            var logoUrl = res.data.logo_thumb_url || res.data.logo_url;
                            if (logoUrl && preview) {
                                preview.style.backgroundImage = 'url(' + logoUrl + ')';
                                preview.style.backgroundSize = 'cover';
                                if (placeholder) placeholder.classList.add('d-none');
                                if (btnRemove) btnRemove.classList.remove('d-none');
                            } else if (!logoUrl && preview) {
                                preview.style.backgroundImage = '';
                                if (placeholder) placeholder.classList.remove('d-none');
                                if (btnRemove) btnRemove.classList.add('d-none');
                            }
                            var msg = messages.saved || 'Saved';
                            if (res.data.redirect_created && res.data.redirect_from && res.data.redirect_to) {
                                msg += '\n' + (messages.redirectCreated || '').replace('{from}', res.data.redirect_from).replace('{to}', res.data.redirect_to);
                            } else if (slugChanged && !res.data.redirect_created) {
                                msg = messages.savedNoRedirect || msg;
                            }
                            if (typeof Swal !== 'undefined') Swal.fire({ icon: 'success', title: msg, timer: 2500, showConfirmButton: false });
                            var goUrl = (res.data.index_url) || (Config.urls && Config.urls.index) || form.action.replace(/\/[^/]+$/, '');
                            setTimeout(function() { window.location.href = goUrl; }, 500);
                        } else if (res.data && res.data.errors) {
                            var errMsg = Object.values(res.data.errors).flat().join(' ');
                            if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: messages.saveError || 'Error', text: errMsg });
                            else alert(errMsg);
                        }
                    }).catch(function() {
                        if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: messages.saveError || 'Error' });
                        else alert(messages.saveError || 'Error');
                    }).finally(function() {
                        if (btn) btn.disabled = false;
                    });
                };

                if (slugChanged && typeof Swal !== 'undefined') {
                    var escape = function(s) { return String(s || '').replace(/</g, '&lt;'); };
                    Swal.fire({
                        icon: 'question',
                        title: messages.redirectConfirmTitle || 'Create redirect?',
                        html: '<p>' + (messages.redirectConfirmText || '') + '</p><p class="mt-3"><strong>' + (messages.redirectFrom || 'From') + ':</strong> /' + escape(originalSlug) + '</p><p><strong>' + (messages.redirectTo || 'To') + ':</strong> /' + escape(newSlug) + '</p>',
                        showCancelButton: true,
                        confirmButtonText: messages.redirectYes || 'Yes',
                        cancelButtonText: messages.redirectNo || 'No'
                    }).then(function(result) {
                        if (result.isConfirmed) doSubmit(true);
                        else if (result.dismiss === Swal.DismissReason.cancel) doSubmit(false);
                    });
                    return;
                }
                if (slugChanged && typeof Swal === 'undefined') {
                    if (confirm((messages.redirectConfirmText || '') + '\n/' + (messages.redirectFrom || '') + ': ' + originalSlug + '\n/' + (messages.redirectTo || '') + ': ' + newSlug)) {
                        doSubmit(true);
                    } else {
                        doSubmit(false);
                    }
                    return;
                }
                doSubmit(true);
            });
        }

        if (document.getElementById('brand-slug') && document.getElementById('brand-slug').value && document.getElementById('brand-slug').value.trim()) {
            debouncedSlugCheck();
        }

        if (Config.isEdit && Config.brandId) initializeBrandHistory();
        initializeBrandSEOTool();
    }

    function buildBrandDiffHtml(props) {
        if (!props || !props.old || !props.attributes) return '';
        var oldVal = props.old;
        var newVal = props.attributes || {};
        var labels = { name: 'Name', slug: 'Slug', status: 'Status', description: 'Description', meta_title: 'Meta title', meta_description: 'Meta description', website_url: 'Website', supplier_id: 'Supplier' };
        var keys = ['name', 'slug', 'status', 'description', 'meta_title', 'meta_description', 'website_url', 'supplier_id'];
        var parts = [];
        function esc(s) { if (s == null) return '\u2014'; var d = document.createElement('div'); d.textContent = String(s); return d.innerHTML; }
        function fmt(v) { if (v === null || v === undefined || v === '') return '\u2014'; return typeof v === 'boolean' ? (v ? 'Yes' : 'No') : String(v); }
        keys.forEach(function(k) {
            if (oldVal[k] !== undefined && String(oldVal[k]) !== String(newVal[k])) {
                var label = labels[k] || k;
                parts.push('<div class="small mt-1"><strong>' + esc(label) + ':</strong> <span class="text-danger">' + esc(fmt(oldVal[k])) + '</span> \u2192 <span class="text-success">' + esc(fmt(newVal[k])) + '</span></div>');
            }
        });
        return parts.length ? '<div class="mt-1 revision-diff">' + parts.join('') + '</div>' : '';
    }

    function loadBrandRevisions(page, append) {
        var listEl = document.getElementById('brand-revisions-list');
        var revisionsUrl = (Config.urls && Config.urls.revisions) || '';
        if (!listEl || !revisionsUrl) return;
        var url = revisionsUrl + (revisionsUrl.indexOf('?') >= 0 ? '&' : '?') + 'page=' + (page || 1) + '&per_page=10';
        var msgs = Config.messages || {};
        if (!append) listEl.innerHTML = '<p class="text-muted small mb-0 py-2">' + (msgs.loading || 'Loading...') + '</p>';
        fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function(r) { return r.json().then(function(d) { return { ok: r.ok, data: d }; }); })
            .then(function(res) {
                if (!res.ok) {
                    if (!append) listEl.innerHTML = '<p class="text-muted small mb-0">' + ((res.data && res.data.message) || 'Error loading history') + '</p>';
                    return;
                }
                var revisions = (res.data && res.data.revisions) || [];
                var meta = (res.data && res.data.meta) || {};
                if (!append) listEl.innerHTML = '';
                if (!append && revisions.length === 0) {
                    listEl.innerHTML = '<p class="text-muted small mb-0">' + (msgs.noRevisionsYet || 'No changes recorded yet.') + '</p>';
                } else if (revisions.length > 0) {
                    revisions.forEach(function(r) {
                        var div = document.createElement('div');
                        div.className = 'list-group-item d-flex justify-content-between align-items-start py-2 px-3';
                        var date = r.created_at ? new Date(r.created_at).toLocaleString() : '';
                        var diffHtml = buildBrandDiffHtml(r.properties || {});
                        div.innerHTML = '<div class="flex-grow-1"><small class="fw-semibold">' + (r.description || 'Updated') + '</small><br><span class="text-muted small">' + (r.causer_name || '') + ' · ' + date + '</span>' + diffHtml + '</div>';
                        listEl.appendChild(div);
                    });
                }
            })
            .catch(function() {
                if (!append) listEl.innerHTML = '<p class="text-muted small mb-0">' + (msgs.saveError || 'Error') + '</p>';
            });
    }

    function initializeBrandHistory() {
        var section = document.getElementById('brandHistorySection');
        var listEl = document.getElementById('brand-revisions-list');
        if (!section || !listEl) return;
        section.addEventListener('shown.bs.collapse', function() {
            loadBrandRevisions(1, false);
        }, { once: false });
    }

    function initializeBrandSEOTool() {
        var SEO_LIMITS = { metaTitle: { optimal: 60, max: 70 }, metaDescription: { optimal: 160, max: 320 } };
        var SERP_LIMITS = { desktop: { title: 60, desc: 155 }, mobile: { title: 50, desc: 120 } };

        function updateProgressBar(input, barWrap, limits) {
            if (!input || !barWrap) return;
            var len = (input.value || '').length;
            var pct = Math.min(100, (len / limits.max) * 100);
            var fill = barWrap.querySelector('.seo-progress-fill');
            var label = barWrap.querySelector('.seo-progress-label');
            if (fill) fill.style.width = pct + '%';
            if (label) label.textContent = len + ' / ' + limits.max;
            barWrap.classList.remove('seo-optimal', 'seo-warning', 'seo-over');
            if (len <= limits.optimal) barWrap.classList.add('seo-optimal');
            else if (len <= limits.max) barWrap.classList.add('seo-warning');
            else barWrap.classList.add('seo-over');
        }
        var titleInput = document.getElementById('brand-meta-title');
        var descInput = document.getElementById('brand-meta-description');
        var titleBar = document.getElementById('brand_meta_title_seo_bar');
        var descBar = document.getElementById('brand_meta_description_seo_bar');
        if (titleInput && titleBar) {
            var upTitle = function() { updateProgressBar(titleInput, titleBar, SEO_LIMITS.metaTitle); };
            titleInput.addEventListener('input', upTitle);
            titleInput.addEventListener('keyup', upTitle);
            upTitle();
        }
        if (descInput && descBar) {
            var upDesc = function() { updateProgressBar(descInput, descBar, SEO_LIMITS.metaDescription); };
            descInput.addEventListener('input', upDesc);
            descInput.addEventListener('keyup', upDesc);
            upDesc();
        }

        function truncateForSerp(str, max) {
            if (!str || str === '\u2014') return str;
            str = String(str);
            if (str.length <= max) return str;
            return str.substring(0, max - 3).trim() + '...';
        }
        function updateSeoPreview() {
            var titleEl = document.getElementById('brand-meta-title');
            var descEl = document.getElementById('brand-meta-description');
            var slugEl = document.getElementById('brand-slug');
            var nameEl = document.getElementById('brand-name-input');
            var title = (titleEl && titleEl.value) || (nameEl && nameEl.value) || '\u2014';
            var desc = (descEl && descEl.value) || '\u2014';
            var slug = (slugEl && slugEl.value) || '';
            var baseUrl = (typeof window.location !== 'undefined' ? window.location.origin : '') + '/brend/' + (slug || 'brand');
            ['desktop', 'mobile'].forEach(function(device) {
                var lim = SERP_LIMITS[device];
                var titleOut = document.getElementById('brand-seo-preview-title-' + device);
                var descOut = document.getElementById('brand-seo-preview-desc-' + device);
                var urlOut = document.getElementById('brand-seo-preview-url-' + device);
                if (titleOut) titleOut.textContent = truncateForSerp(title, lim.title);
                if (descOut) descOut.textContent = truncateForSerp(desc, lim.desc);
                if (urlOut) urlOut.textContent = baseUrl;
            });
        }
        document.querySelectorAll('input[name="brand-seo-preview-device"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                var desktop = document.getElementById('brand-seo-serp-desktop');
                var mobile = document.getElementById('brand-seo-serp-mobile');
                if (this.value === 'desktop') {
                    if (desktop) desktop.classList.remove('d-none');
                    if (mobile) mobile.classList.add('d-none');
                } else {
                    if (desktop) desktop.classList.add('d-none');
                    if (mobile) mobile.classList.remove('d-none');
                }
            });
        });
        ['brand-meta-title', 'brand-meta-description', 'brand-slug', 'brand-name-input'].forEach(function(id) {
            var el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', updateSeoPreview);
                el.addEventListener('change', updateSeoPreview);
            }
        });
        updateSeoPreview();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    window.CatalogBrandForm = { init: init };
})(window, document);
