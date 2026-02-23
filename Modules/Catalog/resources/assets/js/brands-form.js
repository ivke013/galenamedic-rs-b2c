/**
 * Catalog Module - Brand Create/Edit Form
 * ========================================
 * Slug check, Summernote init, logo zone, AJAX submit (edit).
 * Requires: jQuery, Summernote, MediaPicker (optional).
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

        var zone = document.getElementById('brand-logo-zone');
        var input = document.getElementById('brand-logo-input');
        var preview = document.getElementById('brand-logo-preview');
        var placeholder = document.getElementById('brand-logo-placeholder');
        var btnRemove = document.getElementById('btn-remove-brand-logo');
        var removeInput = document.getElementById('brand-remove-image');
        var imageMediaIdInput = document.getElementById('brand-image-media-id');

        if (zone && input) {
            zone.addEventListener('click', function(e) {
                if (!e.target.closest('#btn-remove-brand-logo') && !e.target.closest('#btn-brand-select-gallery')) input.click();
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
                    if (imageMediaIdInput) imageMediaIdInput.value = '';
                }
            });
        }
        if (btnRemove) {
            btnRemove.addEventListener('click', function(e) {
                e.preventDefault(); e.stopPropagation();
                if (preview) preview.style.backgroundImage = '';
                if (placeholder) placeholder.classList.remove('d-none');
                btnRemove.classList.add('d-none');
                if (input) input.value = '';
                if (removeInput) removeInput.value = '1';
                if (imageMediaIdInput) imageMediaIdInput.value = '';
            });
        }

        document.getElementById('btn-brand-select-gallery') && document.getElementById('btn-brand-select-gallery').addEventListener('click', function(e) {
            e.preventDefault();
            if (typeof MediaPicker !== 'undefined') {
                var opts = {
                    onSelect: function(selected) {
                        if (selected && selected.id && preview) {
                            preview.style.backgroundImage = 'url(' + (selected.url || '') + ')';
                            preview.style.backgroundSize = 'cover';
                            if (placeholder) placeholder.classList.add('d-none');
                            if (btnRemove) btnRemove.classList.remove('d-none');
                            if (removeInput) removeInput.value = '0';
                            if (imageMediaIdInput) imageMediaIdInput.value = selected.id;
                        }
                    }
                };
                if (Config.brendoviFolderId) opts.uploadFolderId = Config.brendoviFolderId;
                MediaPicker.open(opts);
            }
        });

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
                            var msg = messages.saved || 'Saved';
                            if (res.data.redirect_created && res.data.redirect_from && res.data.redirect_to) {
                                msg += '\n' + (messages.redirectCreated || '').replace('{from}', res.data.redirect_from).replace('{to}', res.data.redirect_to);
                            } else if (slugChanged && !res.data.redirect_created) {
                                msg = messages.savedNoRedirect || msg;
                            }
                            if (typeof Swal !== 'undefined') Swal.fire({ icon: 'success', title: msg, timer: 2500, showConfirmButton: false });
                            setTimeout(function() { window.location.href = (Config.urls && Config.urls.index) || form.action.replace(/\/[^/]+$/, ''); }, 500);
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
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    window.CatalogBrandForm = { init: init };
})(window, document);
