/**
 * Catalog Module - Product Form
 * =============================
 * Product create/edit form: SKU/slug auto-fill, Summernote editors, category tree,
 * image upload, product selection modals, AJAX submit.
 * Requires: jQuery, Summernote, Bootstrap, SweetAlert2 (optional)
 * Config: #product-form-config script (JSON) or window.__PRODUCT_FORM_CONFIG__
 */
(function() {
    'use strict';

    function getConfig() {
        try {
            var el = document.getElementById('product-form-config');
            if (el && el.textContent) {
                return JSON.parse(el.textContent);
            }
        } catch (e) {}
        return window.__PRODUCT_FORM_CONFIG__ || {};
    }

    var cfg = getConfig();
    var isEdit = !!cfg.isEdit;
    var routes = cfg.routes || {};
    var productType = cfg.type || 'simple';
    var selectedProducts = cfg.selectedProducts || { related: [], upsell: [], crosssell: [], grouped: [] };
    var categoryIds = cfg.categoryIds || [];
    var productId = cfg.productId || null;
    var bundleOptions = Array.isArray(cfg.bundleOptions) ? JSON.parse(JSON.stringify(cfg.bundleOptions)) : [];
    var currentBundleOptionIndex = null;

    var currentProductSelectionType = null;
    var selectedCategoryIds = categoryIds;
    var categoryTreeData = [];
    var productSlugLastAvailable = null;
    var productSkuLastAvailable = null;

    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || (document.querySelector('input[name="_token"]') || {}).value || '';

    var SUMMERNOTE_TOOLBAR_FULL = [
        ['style', ['style', 'bold', 'italic', 'underline', 'clear']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['insert', ['link', 'picture']],
        ['view', ['codeview']]
    ];
    var SUMMERNOTE_TOOLBAR_SHORT = [
        ['style', ['bold', 'italic', 'underline', 'clear']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['insert', ['link', 'picture']],
        ['view', ['codeview']]
    ];
    var SEO_LIMITS = { metaTitle: { optimal: 60, max: 70 }, metaDescription: { optimal: 160, max: 320 } };

    /**
     * Initialize product form: bind all handlers and load existing data when editing.
     */
    function init() {
        initializeSKUAutoPopulate();
        initializeNextSku();
        initializeSpecialPriceValidation();
        initializeWeightUnitValidation();
        initializeSEOLengthCounters();
        initializeSEOPreview();
        initializeSummernoteEditors();
        initializeCategoryTree();
        initializeImageUpload();
        initializeProductSelectionModals();
        initializeCategoryCreateModal();
        initializeBrandCreateModal();
        initializeProductVideos();
        initializeCountryDropdown();
        initializeProductSlugCheck();
        initializeSkuCheck();
        initializeAJAXForm();
        initializeBrandSelect2();
        var bundleContainer = document.getElementById('bundle-options-container');
        if (productType === 'bundle' || bundleContainer) initializeBundleConfiguration();
        if (isEdit) loadExistingProductData();
        if (isEdit && productId) initializeProductHistory();
    }

    /**
     * Load existing product data for edit mode (categories, related/upsell/crosssell).
     */
    function loadExistingProductData() {
        if (categoryIds.length > 0) {
            setTimeout(function() {
                var select = document.getElementById('category-select');
                if (select) {
                    Array.from(select.options).forEach(function(option) {
                        if (categoryIds.indexOf(parseInt(option.value, 10)) >= 0) {
                            option.selected = true;
                        }
                    });
                }
            }, 500);
        }
        updateProductList('related');
        updateProductList('upsell');
        updateProductList('crosssell');
        updateProductList('grouped');
    }

    /* --- Next SKU: pre-fill on create form via AJAX --- */
    function initializeNextSku() {
        if (isEdit || !routes.productsNextSku) return;
        var skuInput = document.getElementById('sku');
        if (!skuInput || skuInput.value.trim() !== '') return;
        fetch(routes.productsNextSku, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data && data.sku && skuInput && !skuInput.value.trim()) {
                    skuInput.value = data.sku;
                }
            })
            .catch(function() {});
    }

    /* --- Slug, Meta Title auto-populate from product name (SKU is auto-assigned on save when empty) --- */
    function initializeSKUAutoPopulate() {
        var nameInput = document.getElementById('name');
        var slugInput = document.getElementById('url_key');
        var metaTitleInput = document.getElementById('meta_title');
        if (!nameInput) return;

        function toSlug(text) {
            return (text || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');
        }
        function shouldAutoFillSlugOrMeta(input) {
            return input && (!input.value.trim() || input.dataset.autoGenerated === 'true');
        }

        nameInput.addEventListener('input', function() {
            var nameVal = (nameInput.value || '').trim();
            var slug = toSlug(nameInput.value);
            if (slugInput && shouldAutoFillSlugOrMeta(slugInput)) {
                slugInput.value = slug;
                slugInput.dataset.autoGenerated = 'true';
            }
            if (metaTitleInput && shouldAutoFillSlugOrMeta(metaTitleInput)) {
                metaTitleInput.value = nameVal;
                metaTitleInput.dataset.autoGenerated = 'true';
            }
            var metaDescInput = document.getElementById('meta_description');
            if (metaDescInput && shouldAutoFillSlugOrMeta(metaDescInput)) {
                metaDescInput.value = nameVal;
                metaDescInput.dataset.autoGenerated = 'true';
            }
        });
        if (slugInput) slugInput.addEventListener('input', function() { slugInput.dataset.autoGenerated = 'false'; });
        if (metaTitleInput) metaTitleInput.addEventListener('input', function() { metaTitleInput.dataset.autoGenerated = 'false'; });
        var metaDescInput = document.getElementById('meta_description');
        if (metaDescInput) metaDescInput.addEventListener('input', function() { metaDescInput.dataset.autoGenerated = 'false'; });
    }

    /* --- Product slug: live availability check (like brand) --- */
    function initializeProductSlugCheck() {
        var slugInput = document.getElementById('url_key');
        var feedbackEl = document.getElementById('product-slug-feedback');
        var routes = cfg.routes || {};
        var messages = (cfg.productSlugMessages || { slugAvailable: 'Slug available', slugTaken: 'Slug taken' });
        var checkTimeout = null;
        var checkAbort = null;

        if (!slugInput) return;

        function clearSlugFeedback() {
            slugInput.classList.remove('is-invalid', 'is-valid');
            if (feedbackEl) { feedbackEl.classList.add('d-none'); feedbackEl.textContent = ''; feedbackEl.className = 'feedback d-none'; }
            productSlugLastAvailable = null;
        }

        function checkProductSlug() {
            var slug = (slugInput.value || '').trim();
            if (!slug) { clearSlugFeedback(); return; }
            if (checkAbort) checkAbort.abort();
            checkAbort = new AbortController();
            var url = (routes.productsCheckSlug || '') + '?slug=' + encodeURIComponent(slug);
            if (cfg.productId) url += '&exclude_product_id=' + encodeURIComponent(cfg.productId);
            if (!routes.productsCheckSlug) return;
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: checkAbort.signal })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    checkAbort = null;
                    productSlugLastAvailable = !!data.available;
                    if (data.available) {
                        slugInput.classList.remove('is-invalid');
                        slugInput.classList.add('is-valid');
                        if (feedbackEl) { feedbackEl.textContent = messages.slugAvailable; feedbackEl.className = 'valid-feedback'; feedbackEl.classList.remove('d-none'); }
                    } else {
                        slugInput.classList.remove('is-valid');
                        slugInput.classList.add('is-invalid');
                        if (feedbackEl) { feedbackEl.textContent = messages.slugTaken; feedbackEl.className = 'invalid-feedback'; feedbackEl.classList.remove('d-none'); }
                    }
                })
                .catch(function(err) {
                    checkAbort = null;
                    if (err.name !== 'AbortError') clearSlugFeedback();
                });
        }

        function debouncedCheck() {
            if (checkTimeout) clearTimeout(checkTimeout);
            checkTimeout = setTimeout(checkProductSlug, 300);
        }

        slugInput.addEventListener('input', function() { debouncedCheck(); });

        var nameInput = document.getElementById('name');
        if (nameInput && slugInput && routes.productsSuggestSlug) {
            nameInput.addEventListener('blur', function() {
                if (slugInput.dataset.autoGenerated === 'false') return;
                var name = (this.value || '').trim();
                if (!name) return;
                fetch(routes.productsSuggestSlug + '?name=' + encodeURIComponent(name), { headers: { 'Accept': 'application/json' } })
                    .then(function(r) { return r.json(); })
                    .then(function(d) {
                        if (d.slug && slugInput) {
                            slugInput.value = d.slug;
                            debouncedCheck();
                        }
                    })
                    .catch(function() {});
            });
        }

        if (slugInput.value && slugInput.value.trim()) debouncedCheck();
    }

    /* --- SKU: live availability check (zauzet / dostupan) --- */
    function initializeSkuCheck() {
        var skuInput = document.getElementById('sku');
        var feedbackEl = document.getElementById('product-sku-feedback');
        var routes = cfg.routes || {};
        var messages = (cfg.productSkuMessages || { skuAvailable: 'SKU is available.', skuTaken: 'This SKU is already in use.' });
        var checkTimeout = null;
        var checkAbort = null;

        if (!skuInput) return;

        function clearSkuFeedback() {
            skuInput.classList.remove('is-invalid', 'is-valid');
            if (feedbackEl) { feedbackEl.classList.add('d-none'); feedbackEl.textContent = ''; feedbackEl.className = 'feedback d-none'; }
            productSkuLastAvailable = null;
        }

        function checkSku() {
            var sku = (skuInput.value || '').trim();
            if (!sku) { clearSkuFeedback(); return; }
            if (checkAbort) checkAbort.abort();
            checkAbort = new AbortController();
            var url = (routes.productsCheckSku || '') + '?sku=' + encodeURIComponent(sku);
            if (cfg.productId) url += '&exclude_product_id=' + encodeURIComponent(cfg.productId);
            if (!routes.productsCheckSku) return;
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: checkAbort.signal })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    checkAbort = null;
                    productSkuLastAvailable = !!data.available;
                    if (data.available) {
                        skuInput.classList.remove('is-invalid');
                        skuInput.classList.add('is-valid');
                        if (feedbackEl) { feedbackEl.textContent = messages.skuAvailable; feedbackEl.className = 'valid-feedback'; feedbackEl.classList.remove('d-none'); }
                    } else {
                        skuInput.classList.remove('is-valid');
                        skuInput.classList.add('is-invalid');
                        if (feedbackEl) { feedbackEl.textContent = messages.skuTaken; feedbackEl.className = 'invalid-feedback'; feedbackEl.classList.remove('d-none'); }
                    }
                })
                .catch(function(err) {
                    checkAbort = null;
                    if (err.name !== 'AbortError') clearSkuFeedback();
                });
        }

        function debouncedCheck() {
            if (checkTimeout) clearTimeout(checkTimeout);
            checkTimeout = setTimeout(checkSku, 300);
        }

        skuInput.addEventListener('input', function() { debouncedCheck(); });

        if (skuInput.value && skuInput.value.trim()) debouncedCheck();
    }

    /* --- Special price: immediate error if greater than price --- */
    function initializeSpecialPriceValidation() {
        var priceEl = document.getElementById('price');
        var specialEl = document.getElementById('special_price');
        var errorEl = document.getElementById('special_price_error');
        if (!priceEl || !specialEl || !errorEl) return;
        function checkSpecialPrice() {
            var price = parseFloat(priceEl.value) || 0;
            var special = specialEl.value === '' ? null : parseFloat(specialEl.value);
            if (special !== null && special > price) {
                specialEl.classList.add('is-invalid');
                errorEl.style.display = 'block';
            } else {
                specialEl.classList.remove('is-invalid');
                errorEl.style.display = 'none';
            }
        }
        priceEl.addEventListener('input', checkSpecialPrice);
        priceEl.addEventListener('change', checkSpecialPrice);
        specialEl.addEventListener('input', checkSpecialPrice);
        specialEl.addEventListener('change', checkSpecialPrice);
        checkSpecialPrice();
    }

    /* --- Weight + Unit: unit required when weight is entered --- */
    function initializeWeightUnitValidation() {
        var weightEl = document.getElementById('weight');
        var unitEl = document.getElementById('unit_of_measure_id');
        var errorEl = document.getElementById('unit_of_measure_error');
        if (!weightEl || !unitEl || !errorEl) return;
        function checkWeightUnit() {
            var weight = weightEl.value === '' ? null : parseFloat(weightEl.value);
            var hasUnit = unitEl.value !== null && unitEl.value !== '';
            var hasWeight = weight !== null && !isNaN(weight) && weight > 0;
            if (hasWeight && !hasUnit) {
                unitEl.classList.add('is-invalid');
                errorEl.style.display = 'block';
            } else {
                unitEl.classList.remove('is-invalid');
                errorEl.style.display = 'none';
            }
        }
        weightEl.addEventListener('input', checkWeightUnit);
        weightEl.addEventListener('change', checkWeightUnit);
        unitEl.addEventListener('change', checkWeightUnit);
        checkWeightUnit();
    }

    /* --- Brand Select2 dropdown --- */
    function initializeBrandSelect2() {
        var el = document.getElementById('brand_id');
        if (el && typeof $ !== 'undefined' && $.fn && $.fn.select2) {
            $(el).select2({ placeholder: 'Select Brand', allowClear: true, width: '100%' });
        }
    }

    /* --- Brand create modal (product form: add brand inline) --- */
    function initializeBrandCreateModal() {
        var addBtn = document.getElementById('btn-add-brand');
        var saveBtn = document.getElementById('save-brand-btn');
        var modalEl = document.getElementById('brandCreateModal');
        var formEl = document.getElementById('brand-create-form');
        var errorEl = document.getElementById('brand-create-error');
        var slugInp = document.getElementById('brand-create-slug');
        var slugFeedbackInvalid = document.getElementById('brand-create-slug-feedback');
        var slugFeedbackValid = document.getElementById('brand-create-slug-valid');
        var brandSlugMessages = (cfg.brandSlugMessages || { slugAvailable: 'Slug available', slugTaken: 'Slug taken' });
        var brandSlugCheckTimeout = null;
        var brandSlugCheckAbort = null;
        var brandSlugLastAvailable = null;

        if (!addBtn || !saveBtn || !modalEl || !formEl) return;

        function clearBrandSlugFeedback() {
            if (slugInp) slugInp.classList.remove('is-invalid', 'is-valid');
            if (slugFeedbackInvalid) { slugFeedbackInvalid.classList.add('d-none'); slugFeedbackInvalid.textContent = ''; }
            if (slugFeedbackValid) { slugFeedbackValid.classList.add('d-none'); slugFeedbackValid.textContent = ''; }
            brandSlugLastAvailable = null;
        }

        function checkBrandSlugAvailability() {
            var slug = slugInp && slugInp.value ? slugInp.value.trim() : '';
            if (!slug) { clearBrandSlugFeedback(); return; }
            if (brandSlugCheckAbort) brandSlugCheckAbort.abort();
            brandSlugCheckAbort = new AbortController();
            var url = (routes.brandsCheckSlug || '') + '?slug=' + encodeURIComponent(slug);
            if (!routes.brandsCheckSlug) return;
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: brandSlugCheckAbort.signal })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    brandSlugCheckAbort = null;
                    if (slugInp && slugFeedbackInvalid && slugFeedbackValid) {
                        brandSlugLastAvailable = !!data.available;
                        if (data.available) {
                            slugInp.classList.remove('is-invalid');
                            slugInp.classList.add('is-valid');
                            slugFeedbackValid.textContent = brandSlugMessages.slugAvailable;
                            slugFeedbackValid.className = 'valid-feedback';
                            slugFeedbackValid.classList.remove('d-none');
                            slugFeedbackInvalid.classList.add('d-none');
                        } else {
                            slugInp.classList.remove('is-valid');
                            slugInp.classList.add('is-invalid');
                            slugFeedbackInvalid.textContent = brandSlugMessages.slugTaken;
                            slugFeedbackInvalid.className = 'invalid-feedback';
                            slugFeedbackInvalid.classList.remove('d-none');
                            slugFeedbackValid.classList.add('d-none');
                        }
                    }
                })
                .catch(function(err) {
                    brandSlugCheckAbort = null;
                    if (err.name !== 'AbortError') clearBrandSlugFeedback();
                });
        }

        function debouncedBrandSlugCheck() {
            if (brandSlugCheckTimeout) clearTimeout(brandSlugCheckTimeout);
            brandSlugCheckTimeout = setTimeout(checkBrandSlugAvailability, 300);
        }

        addBtn.addEventListener('click', function() {
            formEl.reset();
            if (errorEl) { errorEl.classList.add('d-none'); errorEl.textContent = ''; }
            clearBrandSlugFeedback();
            var logoPreview = document.getElementById('brand-create-logo-preview');
            var logoPlaceholder = document.getElementById('brand-create-logo-placeholder');
            var logoInput = document.getElementById('brand-create-logo-input');
            var btnRemoveLogo = document.getElementById('btn-remove-brand-create-logo');
            if (logoPreview) logoPreview.style.backgroundImage = '';
            if (logoPlaceholder) logoPlaceholder.classList.remove('d-none');
            if (logoInput) logoInput.value = '';
            if (btnRemoveLogo) { btnRemoveLogo.classList.add('d-none'); }
            var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();
        });

        if (slugInp) {
            slugInp.addEventListener('input', function() {
                this.dataset.manuallyEdited = '1';
                debouncedBrandSlugCheck();
            });
        }
        var nameInp = document.getElementById('brand-create-name');
        if (nameInp && slugInp && routes.brandsSuggestSlug) {
            nameInp.addEventListener('blur', function() {
                if (slugInp.dataset.manuallyEdited) return;
                var name = (this.value || '').trim();
                if (!name) return;
                fetch(routes.brandsSuggestSlug + '?name=' + encodeURIComponent(name), { headers: { 'Accept': 'application/json' } })
                    .then(function(r) { return r.json(); })
                    .then(function(d) {
                        if (d.slug && slugInp) {
                            slugInp.value = d.slug;
                            debouncedBrandSlugCheck();
                        }
                    })
                    .catch(function() {});
            });
        }

        var logoZone = document.getElementById('brand-create-logo-zone');
        var logoInput = document.getElementById('brand-create-logo-input');
        var logoPreview = document.getElementById('brand-create-logo-preview');
        var logoPlaceholder = document.getElementById('brand-create-logo-placeholder');
        var btnRemoveLogo = document.getElementById('btn-remove-brand-create-logo');
        if (logoZone && logoInput) {
            logoZone.addEventListener('click', function(e) {
                if (!e.target.closest('#btn-remove-brand-create-logo')) logoInput.click();
            });
            logoInput.addEventListener('change', function() {
                var f = this.files[0];
                if (f) {
                    var r = new FileReader();
                    r.onload = function() {
                        if (logoPreview) logoPreview.style.backgroundImage = 'url(' + r.result + ')';
                    };
                    r.readAsDataURL(f);
                    if (logoPlaceholder) logoPlaceholder.classList.add('d-none');
                    if (btnRemoveLogo) btnRemoveLogo.classList.remove('d-none');
                }
            });
        }
        if (btnRemoveLogo) {
            btnRemoveLogo.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                if (logoPreview) logoPreview.style.backgroundImage = '';
                if (logoPlaceholder) logoPlaceholder.classList.remove('d-none');
                btnRemoveLogo.classList.add('d-none');
                if (logoInput) logoInput.value = '';
            });
        }

        saveBtn.addEventListener('click', function() {
            var nameInpEl = document.getElementById('brand-create-name');
            var slugInpEl = document.getElementById('brand-create-slug');
            if (!nameInpEl || !nameInpEl.value.trim()) {
                if (errorEl) { errorEl.textContent = 'Brand name is required.'; errorEl.classList.remove('d-none'); }
                return;
            }
            var slugVal = slugInpEl && slugInpEl.value ? slugInpEl.value.trim() : '';
            if (slugVal && brandSlugLastAvailable === false) {
                if (errorEl) {
                    errorEl.textContent = brandSlugMessages.slugTaken || 'Slug taken.';
                    errorEl.classList.remove('d-none');
                }
                return;
            }
            if (errorEl) errorEl.classList.add('d-none');
            saveBtn.disabled = true;
            var fd = new FormData(formEl);
            fd.append('status', 'active');
            fetch(routes.brandsStore || '', {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.id) {
                        var sel = document.getElementById('brand_id');
                        if (sel) {
                            var opt = document.createElement('option');
                            opt.value = data.id;
                            opt.textContent = data.name || nameInpEl.value.trim();
                            sel.appendChild(opt);
                            sel.value = data.id;
                            if (typeof $ !== 'undefined' && $.fn && $.fn.select2) {
                                try { $(sel).trigger('change'); } catch (e) {}
                            }
                        }
                        bootstrap.Modal.getInstance(modalEl).hide();
                        formEl.reset();
                    } else if (data.errors) {
                        var msg = Object.values(data.errors).flat().join(' ');
                        if (errorEl) { errorEl.textContent = msg; errorEl.classList.remove('d-none'); }
                    }
                })
                .catch(function(e) {
                    if (errorEl) { errorEl.textContent = 'Error creating brand. Please try again.'; errorEl.classList.remove('d-none'); }
                    console.error('Error creating brand:', e);
                })
                .finally(function() { saveBtn.disabled = false; });
        });
    }

    /* --- Product videos: Add Video modal, Get Video Information (oEmbed), remove --- */
    function initializeProductVideos() {
        var addBtn = document.getElementById('btn-add-video');
        var modalEl = document.getElementById('addVideoModal');
        var getInfoBtn = document.getElementById('btn-get-video-info');
        var confirmBtn = document.getElementById('btn-add-video-confirm');
        var listEl = document.getElementById('product-videos-list');
        var emptyEl = document.getElementById('product-videos-empty');
        var urlInp = document.getElementById('video-url');
        var titleInp = document.getElementById('video-title');
        var descInp = document.getElementById('video-description');
        var previewEmpty = document.getElementById('video-preview-empty');
        var previewContent = document.getElementById('video-preview-content');
        var previewIframe = document.getElementById('video-preview-iframe');
        var previewMeta = document.getElementById('video-preview-meta');
        if (!addBtn || !modalEl || !listEl || !emptyEl || !urlInp || !titleInp || !confirmBtn) return;

        addBtn.addEventListener('click', function() {
            resetVideoModal();
            var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();
        });

        getInfoBtn?.addEventListener('click', function() {
            var url = (urlInp.value || '').trim();
            if (!url) {
                if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'warning', title: 'Enter video URL first', showConfirmButton: false, timer: 3000 });
                else alert('Enter video URL first.');
                return;
            }
            getInfoBtn.disabled = true;
            fetchOEmbed(url)
                .then(function(data) {
                    if (data && data.title) titleInp.value = data.title;
                    if (data && data.description) descInp.value = data.description || '';
                    if (data && (data.html || data.thumbnail_url || data.embed_url)) {
                        if (previewEmpty) previewEmpty.classList.add('d-none');
                        if (previewContent) previewContent.classList.remove('d-none');
                        if (previewIframe) {
                            if (data.html) {
                                previewIframe.srcdoc = data.html;
                                previewIframe.removeAttribute('src');
                            } else if (data.embed_url) {
                                previewIframe.src = data.embed_url;
                                previewIframe.removeAttribute('srcdoc');
                            }
                        }
                        if (previewMeta) previewMeta.textContent = (data.author_name ? 'By ' + data.author_name : '') + (data.thumbnail_url ? ' | Thumbnail' : '');
                    } else {
                        if (previewEmpty) previewEmpty.classList.remove('d-none');
                        if (previewContent) previewContent.classList.add('d-none');
                    }
                })
                .catch(function() {
                    if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: 'Could not fetch video info', showConfirmButton: false, timer: 3000 });
                    else alert('Could not fetch video information.');
                })
                .finally(function() { getInfoBtn.disabled = false; });
        });

        confirmBtn.addEventListener('click', function() {
            var url = (urlInp.value || '').trim();
            var title = (titleInp.value || '').trim();
            if (!url) {
                if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'warning', title: 'URL is required', showConfirmButton: false, timer: 3000 });
                else alert('URL is required.');
                return;
            }
            if (!title) {
                if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'warning', title: 'Title is required', showConfirmButton: false, timer: 3000 });
                else alert('Title is required.');
                return;
            }
            var description = (descInp.value || '').trim();
            var position = listEl.querySelectorAll('.video-card').length;
            var thumbUrl = extractThumbnailFromUrl(url);
            var card = document.createElement('div');
            card.className = 'video-card mb-2 p-2 border rounded bg-white';
            var thumbHtml = thumbUrl
                ? '<img src="' + escapeHtml(thumbUrl) + '" alt="" style="width: 100%; height: 100%; object-fit: cover;">'
                : '<div class="d-flex align-items-center justify-content-center h-100 text-muted"><i class="ki-duotone ki-video fs-4"></i></div>';
            card.innerHTML =
                '<div class="d-flex gap-2 align-items-start">' +
                '<div class="video-thumb flex-shrink-0" style="width: 80px; height: 45px; background: #e9ecef; border-radius: 4px; overflow: hidden;">' + thumbHtml + '</div>' +
                '<div class="flex-grow-1 min-w-0">' +
                '<div class="fw-semibold text-truncate" title="' + escapeHtml(title) + '">' + escapeHtml(title) + '</div>' +
                '<div class="small text-muted text-truncate">' + escapeHtml(url) + '</div></div>' +
                '<button type="button" class="btn btn-sm btn-icon btn-light-danger flex-shrink-0 btn-remove-video" title="Remove"><i class="ki-duotone ki-trash fs-5"></i></button></div>' +
                '<input type="hidden" name="product_videos[][url]" value="' + escapeHtml(url) + '">' +
                '<input type="hidden" name="product_videos[][title]" value="' + escapeHtml(title) + '">' +
                '<input type="hidden" name="product_videos[][description]" value="' + escapeHtml(description) + '">' +
                '<input type="hidden" name="product_videos[][position]" value="' + position + '">';
            listEl.appendChild(card);
            emptyEl.classList.add('d-none');
            bootstrap.Modal.getInstance(modalEl).hide();
            resetVideoModal();
        });

        listEl.addEventListener('click', function(e) {
            var btn = e.target.closest('.btn-remove-video');
            if (!btn) return;
            var card = btn.closest('.video-card');
            if (card) {
                card.remove();
                reindexVideoPositions();
                if (listEl.querySelectorAll('.video-card').length === 0) emptyEl.classList.remove('d-none');
            }
        });

        function resetVideoModal() {
            if (urlInp) urlInp.value = '';
            if (titleInp) titleInp.value = '';
            if (descInp) descInp.value = '';
            var previewImg = document.getElementById('video-preview-image');
            if (previewImg) previewImg.value = '';
            if (previewEmpty) previewEmpty.classList.remove('d-none');
            if (previewContent) previewContent.classList.add('d-none');
            if (previewIframe) { previewIframe.srcdoc = ''; previewIframe.removeAttribute('src'); }
            if (previewMeta) previewMeta.textContent = '';
        }

        function reindexVideoPositions() {
            listEl.querySelectorAll('.video-card').forEach(function(card, i) {
                var posInput = card.querySelector('input[name="product_videos[][position]"]');
                if (posInput) posInput.value = i;
            });
        }

        function escapeHtml(s) {
            if (!s) return '';
            var div = document.createElement('div');
            div.textContent = s;
            return div.innerHTML;
        }
    }

    function fetchOEmbed(url) {
        var base = routes.videoOembed || '';
        if (!base) return Promise.reject(new Error('oEmbed route not configured'));
        var sep = base.indexOf('?') >= 0 ? '&' : '?';
        var oembedUrl = base + sep + 'url=' + encodeURIComponent(url);
        return fetch(oembedUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(json) {
                if (json && json.success) return json;
                throw new Error(json && json.message ? json.message : 'oEmbed failed');
            });
    }

    function extractThumbnailFromUrl(url) {
        var m;
        if ((m = url.match(/youtube\.com\/watch\?v=([^&]+)/)) || (m = url.match(/youtu\.be\/([^?]+)/))) {
            return 'https://img.youtube.com/vi/' + m[1] + '/default.jpg';
        }
        return '';
    }

    function initializeSEOLengthCounters() {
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
        function attachProgressBar(inputId, barWrapId, limits) {
            var input = document.getElementById(inputId);
            var wrap = document.getElementById(barWrapId);
            if (!input || !wrap) return;
            var update = function() { updateProgressBar(input, wrap, limits); };
            input.addEventListener('input', update);
            input.addEventListener('keyup', update);
            update();
        }
        attachProgressBar('meta_title', 'meta_title_seo_bar', SEO_LIMITS.metaTitle);
        attachProgressBar('meta_description', 'meta_description_seo_bar', SEO_LIMITS.metaDescription);
    }

    /* --- SEO SERP preview (desktop/mobile) --- */
    function initializeSEOPreview() {
        var SERP_LIMITS = { desktop: { title: 60, desc: 155 }, mobile: { title: 50, desc: 120 } };
        function truncateForSerp(str, max) {
            if (!str || str === '\u2014') return str;
            str = String(str);
            if (str.length <= max) return str;
            return str.substring(0, max - 3).trim() + '...';
        }
        function updateSeoPreview() {
            var titleEl = document.getElementById('meta_title');
            var descEl = document.getElementById('meta_description');
            var slugEl = document.getElementById('url_key');
            var nameEl = document.getElementById('name');
            var title = (titleEl && titleEl.value) || (nameEl && nameEl.value) || '\u2014';
            var desc = (descEl && descEl.value) || '\u2014';
            var slug = (slugEl && slugEl.value) || '';
            var baseUrl = (typeof window.location !== 'undefined' ? window.location.origin : '') + '/product/' + (slug || 'product');
            ['desktop', 'mobile'].forEach(function(device) {
                var lim = SERP_LIMITS[device];
                var titleOut = document.getElementById('seo-preview-title-' + device);
                var descOut = document.getElementById('seo-preview-desc-' + device);
                var urlOut = document.getElementById('seo-preview-url-' + device);
                if (titleOut) titleOut.textContent = truncateForSerp(title, lim.title);
                if (descOut) descOut.textContent = truncateForSerp(desc, lim.desc);
                if (urlOut) urlOut.textContent = baseUrl;
            });
        }
        function initDeviceToggle() {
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
        ['meta_title', 'meta_description', 'url_key', 'name'].forEach(function(id) {
            var el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', updateSeoPreview);
                el.addEventListener('change', updateSeoPreview);
            }
        });
        updateSeoPreview();
        initDeviceToggle();
    }

    /* --- Summernote rich text editors (description, short description) --- */
    function initializeSummernoteEditors() {
        var descTextarea = document.getElementById('description');
        var shortTextarea = document.getElementById('short_description');
        if (typeof $ === 'undefined' || !$.fn.summernote || !descTextarea || !shortTextarea) return;

        var uploadUrl = routes.mediaUpload || '';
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
        function uploadImg($editor, files) {
            if (!files || !files[0] || !uploadUrl) return;
            var fd = new FormData();
            fd.append('file', files[0]);
            fd.append('_token', csrf);
            fetch(uploadUrl, {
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
        }

        $('#description').summernote({
            height: 280,
            toolbar: SUMMERNOTE_TOOLBAR_FULL,
            callbacks: { onImageUpload: function(files) { uploadImg($('#description'), files); } }
        });
        $('#short_description').summernote({
            height: 150,
            toolbar: SUMMERNOTE_TOOLBAR_SHORT,
            callbacks: { onImageUpload: function(files) { uploadImg($('#short_description'), files); } }
        });
    }

    /* --- Category tree select (multi-select dropdown) --- */
    function initializeCategoryTree() {
        var treeUrl = routes.categoriesTree || '';
        if (!treeUrl) return;
        fetch(treeUrl)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                categoryTreeData = data;
                renderCategoryTree(data);
                updateCategoryInput();
                var input = document.getElementById('category-select-input');
                var dropdown = document.getElementById('category-dropdown');
                if (input && dropdown) {
                    function syncW() {
                        dropdown.style.width = input.offsetWidth + 'px';
                    }
                    syncW();
                    window.addEventListener('resize', syncW);
                    var bsDropdown = (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) ? new bootstrap.Dropdown(input) : null;
                    input.addEventListener('click', function() {
                        syncW();
                        if (bsDropdown) bsDropdown.toggle();
                        else dropdown.classList.toggle('show');
                    });
                    document.getElementById('category-search')?.addEventListener('input', function() {
                        filterCategories(this.value.toLowerCase());
                    });
                    document.getElementById('category-done-btn')?.addEventListener('click', function() {
                        if (bsDropdown) bsDropdown.hide();
                        else dropdown.classList.remove('show');
                    });
                    document.addEventListener('click', function(e) {
                        if (!input.contains(e.target) && !dropdown.contains(e.target)) {
                            if (bsDropdown) bsDropdown.hide();
                            else dropdown.classList.remove('show');
                        }
                    });
                }
            })
            .catch(function(e) { console.error('Error loading categories:', e); });
    }

    /** Recursively render category tree in dropdown. */
    function renderCategoryTree(categories, parentId, level, container) {
        level = level || 0;
        var target = container || document.getElementById('category-tree-list');
        if (!target) return;
        if (level === 0 && !container) target.innerHTML = '';
        (categories || []).forEach(function(category) {
            var hasChildren = category.children && category.children.length > 0;
            var isChecked = selectedCategoryIds.indexOf(parseInt(category.id, 10)) >= 0;
            var indent = level * 20;
            var row = document.createElement('div');
            row.id = 'cat-item-' + category.id;
            row.className = 'category-item';
            row.style.cssText = 'padding: 5px 0; padding-left: ' + indent + 'px; display: flex; align-items: center; cursor: pointer; position: relative;';
            row.dataset.categoryId = category.id;
            var chevronHtml = hasChildren ? '<span class="category-chevron" style="margin-right: 5px; width: 16px; display: inline-block; text-align: center; cursor: pointer;"><i class="fas fa-chevron-down" style="font-size: 10px; color: #666;"></i></span>' : '<span style="margin-right: 5px; width: 16px; display: inline-block;"></span>';
            var lineHtml = level > 0 ? '<span style="position: absolute; left: ' + ((level - 1) * 20 + 8) + 'px; top: 0; bottom: 0; width: 1px; border-left: 1px dashed #ccc;"></span>' : '';
            row.innerHTML = lineHtml + chevronHtml + '<input type="checkbox" class="category-checkbox" value="' + category.id + '" ' + (isChecked ? 'checked' : '') + ' style="margin-right: 8px; cursor: pointer;"><span class="category-name" style="flex: 1;">' + (category.text || '').replace(/</g, '&lt;') + '</span>';
            target.appendChild(row);
            if (hasChildren) {
                row.querySelector('.category-chevron').addEventListener('click', function(e) {
                    e.stopPropagation();
                    var children = document.getElementById('cat-children-' + category.id);
                    if (children) {
                        var vis = children.style.display !== 'none';
                        children.style.display = vis ? 'none' : 'block';
                        var icon = row.querySelector('.category-chevron i');
                        if (icon) icon.className = vis ? 'fas fa-chevron-down' : 'fas fa-chevron-up';
                    }
                });
                var childrenDiv = document.createElement('div');
                childrenDiv.className = 'category-children';
                childrenDiv.id = 'cat-children-' + category.id;
                childrenDiv.dataset.parentId = category.id;
                childrenDiv.style.display = 'none';
                target.appendChild(childrenDiv);
                renderCategoryTree(category.children, category.id, level + 1, childrenDiv);
            }
            var cb = row.querySelector('.category-checkbox');
            cb.addEventListener('change', function() {
                toggleCategorySelection(parseInt(this.value, 10), this.checked);
            });
            row.addEventListener('click', function(e) {
                if (e.target.type !== 'checkbox' && !e.target.closest('.category-chevron')) {
                    cb.checked = !cb.checked;
                    toggleCategorySelection(parseInt(cb.value, 10), cb.checked);
                }
            });
        });
    }

    function toggleCategorySelection(categoryId, isChecked) {
        if (isChecked) {
            if (selectedCategoryIds.indexOf(categoryId) < 0) selectedCategoryIds.push(categoryId);
        } else {
            selectedCategoryIds = selectedCategoryIds.filter(function(id) { return id !== categoryId; });
        }
        updateCategoryInput();
    }

    /** Sync selected category IDs to hidden input and display. */
    function updateCategoryInput() {
        var hidden = document.getElementById('category_ids');
        var input = document.getElementById('category-select-input');
        if (hidden) hidden.value = JSON.stringify(selectedCategoryIds);
        if (input) {
            if (selectedCategoryIds.length === 0) {
                input.value = '';
                input.placeholder = 'Select...';
            } else {
                input.value = getCategoryNamesByIds(selectedCategoryIds, categoryTreeData).join(', ');
                input.classList.remove('is-invalid');
            }
        }
    }

    function getCategoryNamesByIds(ids, categories) {
        var names = [];
        (categories || []).forEach(function(c) {
            if (ids.indexOf(parseInt(c.id, 10)) >= 0) names.push(c.text);
            if (c.children && c.children.length) names = names.concat(getCategoryNamesByIds(ids, c.children));
        });
        return names;
    }

    function filterCategories(searchTerm) {
        document.querySelectorAll('.category-item').forEach(function(item) {
            var name = (item.querySelector('.category-name') || {}).textContent.toLowerCase() || '';
            var match = name.indexOf(searchTerm) >= 0;
            item.style.display = match ? 'flex' : 'none';
            if (match) {
                var p = item.parentElement;
                while (p && p.id !== 'category-tree-list') {
                    if (p.classList && p.classList.contains('category-children')) {
                        var pid = p.dataset.parentId;
                        var pi = document.getElementById('cat-item-' + pid);
                        if (pi) {
                            pi.style.display = 'flex';
                            var ch = document.getElementById('cat-children-' + pid);
                            if (ch) ch.style.display = 'block';
                        }
                    }
                    p = p.parentElement;
                }
            }
        });
    }

    /* --- Product images: keep hidden ID list in sync with visible grid (Save purges orphans in DB) --- */
    var productImageMessages = cfg.productImageMessages || {};

    function collectImageMediaIds() {
        var ids = [];
        document.querySelectorAll('.product-images-upload .image-card[data-media-id]').forEach(function(card) {
            var id = parseInt(card.getAttribute('data-media-id'), 10);
            if (!isNaN(id)) {
                ids.push(id);
            }
        });
        return ids;
    }

    function syncImageMediaIdsInput() {
        var input = document.getElementById('image_media_ids');
        if (input) {
            input.value = JSON.stringify(collectImageMediaIds());
        }
        updateProductImageCount();
    }

    function updateProductImageCount() {
        var el = document.getElementById('product-image-count');
        var btn = document.getElementById('product-delete-all-images-btn');
        var count = collectImageMediaIds().length;
        if (el) {
            var tpl = el.getAttribute('data-template') || (count + ' image(s)');
            el.textContent = tpl.indexOf(':count') >= 0 ? tpl.replace(':count', String(count)) : tpl;
        }
        if (btn) {
            btn.disabled = count === 0;
        }
    }

    function deleteAllProductImages() {
        var deleteAllUrl = routes.productsDeleteAllImages || '';
        if (!deleteAllUrl || !isEdit) {
            return;
        }
        var confirmMsg = productImageMessages.deleteAllConfirm || 'Delete all images?';
        function runDelete() {
            fetch(deleteAllUrl, {
                method: 'DELETE',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                credentials: 'same-origin',
            })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data && data.success) {
                        document.querySelectorAll('.product-images-upload .image-card[data-media-id]').forEach(function(c) { c.remove(); });
                        var primaryInput = document.getElementById('primary_image_id');
                        if (primaryInput) {
                            primaryInput.value = '';
                        }
                        syncImageMediaIdsInput();
                        if (typeof loadProductRevisions === 'function') {
                            loadProductRevisions(1, false);
                        }
                        var msg = data.message || productImageMessages.deleteAllSuccess || 'All images deleted';
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: msg, showConfirmButton: false, timer: 3000, timerProgressBar: true });
                        }
                    }
                });
        }
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: productImageMessages.deleteAllTitle || 'Delete all?',
                text: confirmMsg,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#f64e60',
                confirmButtonText: productImageMessages.deleteAllYes || 'Yes, delete all',
            }).then(function(r) {
                if (r.isConfirmed) {
                    runDelete();
                }
            });
        } else if (confirm(confirmMsg)) {
            runDelete();
        }
    }

    /* --- Image upload (AJAX on edit, preview + form submit on create) --- */
    function initializeImageUpload() {
        var imageInput = document.getElementById('product-images');
        var previewContainer = document.getElementById('image-preview-container');
        var uploadZone = document.getElementById('upload-zone');
        if (!imageInput || !previewContainer) return;

        var uploadUrl = isEdit && productId && (routes.productsUploadImages || '');

        function renderPreviews() {
            var files = Array.from(imageInput.files || []);
            previewContainer.innerHTML = '';
            if (files.length === 0) {
                previewContainer.style.display = 'none';
                return;
            }
            previewContainer.style.display = 'grid';
            files.forEach(function(file, index) {
                var reader = new FileReader();
                reader.onload = function(ev) {
                    var primaryIndex = (document.getElementById('primary_image_index') || {}).value || '0';
                    var isPrimary = String(index) === String(primaryIndex);
                    var div = document.createElement('div');
                    div.className = 'image-card preview-card';
                    div.dataset.previewIndex = index;
                    div.innerHTML = '<img src="' + ev.target.result + '" alt="">' +
                        (isPrimary ? '<span class="badge-primary">Primarna</span>' : '') +
                        '<div class="card-overlay"><button type="button" class="btn-action" onclick="event.stopPropagation(); ProductForm.setPrimaryImagePreview(' + index + ')" title="Postavi kao primarnu"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg></button></div>' +
                        '<button type="button" class="btn-remove-preview" onclick="event.stopPropagation(); ProductForm.removeImagePreview(' + index + ')" title="Ukloni">×</button>';
                    previewContainer.appendChild(div);
                };
                reader.readAsDataURL(file);
            });
        }

        function doAjaxUpload(files) {
            if (!uploadUrl || !files || files.length === 0) return;
            var fd = new FormData();
            fd.append('_token', csrf);
            for (var i = 0; i < files.length; i++) fd.append('images[]', files[i]);
            fetch(uploadUrl, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (!res.success) {
                        return;
                    }
                    if (res.media && res.media.length) {
                        var grid = document.getElementById('images-grid');
                        var container = document.getElementById('product-images-grid');
                        var beforeEl = document.getElementById('image-preview-container');
                        var primaryInput = document.getElementById('primary_image_id');
                        var area = grid || container;
                        var hadImages = area && area.querySelectorAll('.image-card').length > 0;
                        var insertTarget = container;
                        var insertBefore = beforeEl;
                        if (!insertTarget) { insertTarget = grid; insertBefore = null; }
                        res.media.forEach(function(m, idx) {
                            var isPrimary = !hadImages && idx === 0;
                            var url = (m.url || '').indexOf('http') === 0 ? m.url : (window.location.origin || '') + (m.url || '');
                            var div = document.createElement('div');
                            div.className = 'image-card';
                            div.dataset.mediaId = m.id;
                            div.innerHTML = '<img src="' + url + '" alt="">' +
                                (isPrimary ? '<span class="badge-primary">Primarna</span>' : '') +
                                '<div class="card-overlay">' +
                                '<button type="button" class="btn-action" onclick="event.stopPropagation(); ProductForm.setPrimaryImage(' + m.id + ')" title="Postavi kao primarnu"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg></button>' +
                                '<button type="button" class="btn-action btn-danger" onclick="event.stopPropagation(); ProductForm.deleteImage(' + m.id + ')" title="Obriši"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg></button></div>';
                            if (insertTarget) {
                                if (insertBefore) insertTarget.insertBefore(div, insertBefore);
                                else insertTarget.appendChild(div);
                            }
                            if (isPrimary && primaryInput) primaryInput.value = m.id;
                        });
                        imageInput.value = '';
                    }
                    syncImageMediaIdsInput();
                    if (res.message && typeof Swal !== 'undefined') {
                        var icon = res.media && res.media.length ? 'success' : (res.skipped_duplicates ? 'info' : 'success');
                        Swal.fire({ toast: true, position: 'top-end', icon: icon, title: res.message, showConfirmButton: false, timer: 2800, timerProgressBar: true });
                    }
                    if (typeof loadProductRevisions === 'function') {
                        loadProductRevisions(1, false);
                    }
                })
                .catch(function() {
                    if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: 'Greška pri upload-u', showConfirmButton: false, timer: 3000, timerProgressBar: true });
                });
        }

        imageInput.addEventListener('change', function() {
            var files = Array.from(imageInput.files || []);
            if (uploadUrl && files.length) {
                doAjaxUpload(files);
            } else if (!uploadUrl) {
                renderPreviews();
            }
        });

        if (uploadZone) {
            ['dragenter', 'dragover'].forEach(function(ev) {
                uploadZone.addEventListener(ev, function(e) { e.preventDefault(); uploadZone.classList.add('dragover'); });
            });
            ['dragleave', 'drop'].forEach(function(ev) {
                uploadZone.addEventListener(ev, function(e) { e.preventDefault(); uploadZone.classList.remove('dragover'); });
            });
            uploadZone.addEventListener('drop', function(e) {
                var files = Array.from(e.dataTransfer.files || []).filter(function(f) { return f.type.indexOf('image/') === 0; });
                if (files.length === 0) return;
                if (uploadUrl) {
                    var dt = new DataTransfer();
                    files.forEach(function(f) { dt.items.add(f); });
                    imageInput.files = dt.files;
                    doAjaxUpload(files);
                    imageInput.value = '';
                } else {
                    var dt = new DataTransfer();
                    Array.from(imageInput.files || []).forEach(function(f) { dt.items.add(f); });
                    files.forEach(function(f) { dt.items.add(f); });
                    imageInput.files = dt.files;
                    renderPreviews();
                }
            });
        }

        var deleteAllBtn = document.getElementById('product-delete-all-images-btn');
        if (deleteAllBtn) {
            deleteAllBtn.addEventListener('click', deleteAllProductImages);
        }
        syncImageMediaIdsInput();
    }

    /** Remove image from preview at index (new uploads). */
    function removeImagePreview(index) {
        var input = document.getElementById('product-images');
        var dt = new DataTransfer();
        var files = Array.from(input.files || []);
        var primaryInput = document.getElementById('primary_image_index');
        var newPrimary = primaryInput ? parseInt(primaryInput.value, 10) : 0;
        files.forEach(function(f, i) {
            if (i !== index) dt.items.add(f);
        });
        input.files = dt.files;
        if (newPrimary === index) newPrimary = 0;
        else if (newPrimary > index) newPrimary = Math.max(0, newPrimary - 1);
        if (primaryInput) primaryInput.value = newPrimary;
        input.dispatchEvent(new Event('change'));
    }

    /** Set primary image in preview (new uploads). */
    function setPrimaryImagePreview(index) {
        var primaryInput = document.getElementById('primary_image_index') || document.getElementById('primary_image_id');
        if (primaryInput) primaryInput.value = index;
        document.querySelectorAll('#image-preview-container .badge-primary').forEach(function(b) { b.remove(); });
        var card = document.querySelector('#image-preview-container .preview-card[data-preview-index="' + index + '"]');
        if (card) {
            var badge = document.createElement('span');
            badge.className = 'badge-primary';
            badge.textContent = 'Primarna';
            card.insertBefore(badge, card.firstChild);
        }
    }

    /** Delete existing image (edit mode only). */
    function deleteImage(imageId) {
        var card = document.querySelector('.image-card[data-media-id="' + imageId + '"]');
        var deleteUrl = (routes.productsDeleteImage || '').replace('__MEDIA_ID__', imageId);
        if (!deleteUrl) return;
        function doDelete() {
            fetch(deleteUrl, {
                method: 'DELETE',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                credentials: 'same-origin'
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data && data.success) {
                    if (card) card.remove();
                    syncImageMediaIdsInput();
                    if (typeof loadProductRevisions === 'function') loadProductRevisions(1, false);
                    if (data.new_primary_id) {
                        document.getElementById('primary_image_id').value = data.new_primary_id;
                        document.querySelectorAll('.product-images-upload .image-card .badge-primary').forEach(function(b) { b.remove(); });
                        var nc = document.querySelector('.product-images-upload .image-card[data-media-id="' + data.new_primary_id + '"]');
                        if (nc) {
                            var b = document.createElement('span');
                            b.className = 'badge-primary';
                            b.textContent = 'Primarna';
                            nc.insertBefore(b, nc.firstChild);
                        }
                    }
                    if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message || 'Slika je obrisana', showConfirmButton: false, timer: 3000, timerProgressBar: true });
                } else {
                    if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: (data && data.message) || 'Greška', showConfirmButton: false, timer: 3000, timerProgressBar: true });
                }
            })
            .catch(function() {
                if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: 'Greška', showConfirmButton: false, timer: 3000, timerProgressBar: true });
            });
        }
        if (typeof Swal !== 'undefined') {
            Swal.fire({ title: 'Obriši sliku?', text: 'Da li ste sigurni?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#f64e60', confirmButtonText: 'Da, obriši' }).then(function(r) {
                if (r.isConfirmed) doDelete();
            });
        } else if (confirm('Obriši sliku?')) doDelete();
    }

    /** Set primary image for existing product (edit mode, AJAX). */
    function setPrimaryImage(imageId) {
        var primaryInput = document.getElementById('primary_image_id');
        var setPrimaryUrl = routes.productsSetPrimaryImage || '';
        if (!setPrimaryUrl) return;
        var fd = new FormData();
        fd.append('_token', csrf);
        fd.append('media_id', imageId);
        fetch(setPrimaryUrl, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data && data.success) {
                    if (typeof loadProductRevisions === 'function') loadProductRevisions(1, false);
                    if (primaryInput) primaryInput.value = imageId;
                    document.querySelectorAll('.product-images-upload .image-card .badge-primary').forEach(function(b) { b.remove(); });
                    var card = document.querySelector('.product-images-upload .image-card[data-media-id="' + imageId + '"]');
                    if (card) {
                        var badge = document.createElement('span');
                        badge.className = 'badge-primary';
                        badge.textContent = 'Primarna';
                        card.insertBefore(badge, card.firstChild);
                    }
                    if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Primarna slika postavljena', showConfirmButton: false, timer: 2000, timerProgressBar: true });
                }
            })
            .catch(function() {
                if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: 'Greška', showConfirmButton: false, timer: 3000, timerProgressBar: true });
            });
    }

    /* --- Product selection modals (related, upsell, cross-sell) --- */
    function initializeProductSelectionModals() {
        document.getElementById('add-related-products-btn')?.addEventListener('click', function() {
            currentProductSelectionType = 'related';
            openProductSelectionModal('Related Products');
        });
        document.getElementById('add-upsell-products-btn')?.addEventListener('click', function() {
            currentProductSelectionType = 'upsell';
            openProductSelectionModal('Up-Sell Products');
        });
        document.getElementById('add-crosssell-products-btn')?.addEventListener('click', function() {
            currentProductSelectionType = 'crosssell';
            openProductSelectionModal('Cross-Sell Products');
        });
        document.getElementById('add-grouped-products-btn')?.addEventListener('click', function() {
            currentProductSelectionType = 'grouped';
            openProductSelectionModal('Grouped Products');
        });
        var searchInput = document.getElementById('product-search-input');
        if (searchInput) {
            var searchTimeout;
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(function() { searchProducts(this.value); }.bind(this), 300);
            });
        }
        document.getElementById('confirm-product-selection')?.addEventListener('click', function() {
            var checked = document.querySelectorAll('#product-search-results input[type="checkbox"]:checked');
            var selected = Array.from(checked).map(function(cb) {
                return { id: parseInt(cb.value, 10), name: cb.dataset.name, sku: cb.dataset.sku };
            });
            if (currentProductSelectionType === 'bundle' && typeof currentBundleOptionIndex === 'number') {
                var opt = bundleOptions[currentBundleOptionIndex];
                if (opt && opt.selections) {
                    selected.forEach(function(p) {
                        if (!opt.selections.find(function(s) { return s.product_id === p.id; })) {
                            opt.selections.push({ product_id: p.id, product_name: p.name || '', product_sku: p.sku || '', qty: 1, price_delta: 0, is_default: false, position: opt.selections.length });
                        }
                    });
                    updateBundleOptionsInput();
                    renderBundleOptions();
                }
                currentBundleOptionIndex = null;
                var modal = document.getElementById('productSelectionModal');
                if (bootstrap && bootstrap.Modal) bootstrap.Modal.getInstance(modal).hide();
                return;
            }
            if (currentProductSelectionType) {
                var arr = selectedProducts[currentProductSelectionType] || [];
                var toAdd = selected.filter(function(p) { return !arr.find(function(sp) { return sp.id === p.id; }); });
                toAdd.forEach(function(p) { p.qty = p.qty || 1; });
                selectedProducts[currentProductSelectionType] = arr.concat(toAdd);
                updateProductList(currentProductSelectionType);
                updateHiddenInputs();
            }
            var modal = document.getElementById('productSelectionModal');
            if (bootstrap && bootstrap.Modal) bootstrap.Modal.getInstance(modal).hide();
        });
    }

    function openProductSelectionModal(title) {
        document.getElementById('productSelectionModalTitle').textContent = title;
        var m = new bootstrap.Modal(document.getElementById('productSelectionModal'));
        m.show();
        searchProducts('');
    }

    /** Search products for selection modal. */
    function searchProducts(query) {
        var url = new URL(routes.productsSearch || '', window.location.origin);
        if (query) url.searchParams.append('search', query);
        if (productId) url.searchParams.append('exclude_id', productId);
        fetch(url)
            .then(function(r) { return r.json(); })
            .then(function(products) {
                var container = document.getElementById('product-search-results');
                container.innerHTML = (products || []).map(function(p) {
                    return '<div class="form-check"><input class="form-check-input" type="checkbox" value="' + p.id + '" data-name="' + (p.name || '').replace(/"/g, '&quot;') + '" data-sku="' + (p.sku || '').replace(/"/g, '&quot;') + '" id="product_' + p.id + '"><label class="form-check-label" for="product_' + p.id + '">' + (p.name || '') + ' (' + (p.sku || '') + ') - ' + (p.price || '') + '</label></div>';
                }).join('');
            })
            .catch(function(e) { console.error('Error searching products:', e); });
    }

    /** Render product list (related/upsell/crosssell/grouped). */
    function updateProductList(type) {
        var list = document.getElementById(type + '-products-list');
        if (!list) return;
        if (type === 'grouped') {
            list.innerHTML = (selectedProducts.grouped || []).map(function(p) {
                var qty = Math.max(1, parseInt(p.qty, 10) || 1);
                return '<div class="d-flex justify-content-between align-items-center p-2 border mb-2"><span class="flex-grow-1">' + (p.name || '').replace(/</g, '&lt;') + ' (' + (p.sku || '') + ')</span>' +
                    '<label class="ms-2 mb-0">Qty:</label><input type="number" class="form-control form-control-sm ms-1 grouped-qty-input" style="width:70px;" min="1" value="' + qty + '" data-product-id="' + p.id + '">' +
                    '<button type="button" class="btn btn-sm btn-danger ms-2" onclick="ProductForm.removeProduct(\'grouped\', ' + p.id + ')">Remove</button></div>';
            }).join('');
            list.querySelectorAll('.grouped-qty-input').forEach(function(input) {
                input.addEventListener('change', function() {
                    var pid = parseInt(this.dataset.productId, 10);
                    var q = Math.max(1, parseInt(this.value, 10) || 1);
                    var item = (selectedProducts.grouped || []).find(function(x) { return x.id === pid; });
                    if (item) { item.qty = q; updateHiddenInputs(); }
                });
            });
        } else {
            list.innerHTML = (selectedProducts[type] || []).map(function(p) {
                return '<div class="d-flex justify-content-between align-items-center p-2 border mb-2"><span>' + (p.name || '').replace(/</g, '&lt;') + ' (' + (p.sku || '') + ')</span><button type="button" class="btn btn-sm btn-danger" onclick="ProductForm.removeProduct(\'' + type + '\', ' + p.id + ')">Remove</button></div>';
            }).join('');
        }
    }

    /** Remove product from related/upsell/crosssell list. */
    function removeProduct(type, productId) {
        selectedProducts[type] = (selectedProducts[type] || []).filter(function(p) { return p.id != productId; });
        updateProductList(type);
        updateHiddenInputs();
    }

    /* --- Bundle configuration (product type = bundle) --- */
    function initializeBundleConfiguration() {
        var container = document.getElementById('bundle-options-container');
        var pricingEl = document.getElementById('bundle_pricing_mode');
        if (pricingEl && (cfg.bundlePricingMode === 'fixed' || cfg.bundlePricingMode === 'dynamic')) pricingEl.value = cfg.bundlePricingMode;
        renderBundleOptions();
        container = document.getElementById('bundle-options-container');
        if (container) {
            container.addEventListener('click', function(e) {
                var btn = e.target.closest('.bundle-add-product-btn');
                if (btn) {
                    var idx = parseInt(btn.getAttribute('data-option-index'), 10);
                    if (!isNaN(idx)) {
                        currentProductSelectionType = 'bundle';
                        currentBundleOptionIndex = idx;
                        openProductSelectionModal('Bundle option: Add product');
                    }
                    return;
                }
                btn = e.target.closest('.bundle-remove-option-btn');
                if (btn) {
                    var idx = parseInt(btn.getAttribute('data-option-index'), 10);
                    if (!isNaN(idx)) removeBundleOption(idx);
                }
                btn = e.target.closest('.bundle-remove-selection-btn');
                if (btn) {
                    var oidx = parseInt(btn.getAttribute('data-option-index'), 10);
                    var pid = parseInt(btn.getAttribute('data-product-id'), 10);
                    if (!isNaN(oidx) && !isNaN(pid)) removeBundleSelection(oidx, pid);
                }
            });
            container.addEventListener('input', function(e) {
                var t = e.target;
                if (!t.classList.contains('bundle-option-title') && !t.classList.contains('bundle-option-description')) return;
                var oidx = t.getAttribute('data-option-index');
                if (oidx === null) return;
                oidx = parseInt(oidx, 10);
                if (isNaN(oidx) || !bundleOptions[oidx]) return;
                if (t.classList.contains('bundle-option-title')) { bundleOptions[oidx].title = t.value; }
                else if (t.classList.contains('bundle-option-description')) { bundleOptions[oidx].description = t.value; }
                updateBundleOptionsInput();
            });
            container.addEventListener('change', function(e) {
                var t = e.target;
                var oidx = t.getAttribute('data-option-index');
                if (oidx === null) return;
                oidx = parseInt(oidx, 10);
                if (isNaN(oidx) || !bundleOptions[oidx]) return;
                if (t.classList.contains('bundle-option-title')) { bundleOptions[oidx].title = t.value; }
                else if (t.classList.contains('bundle-option-description')) { bundleOptions[oidx].description = t.value; }
                else if (t.classList.contains('bundle-option-required')) { bundleOptions[oidx].required = t.checked; }
                else if (t.classList.contains('bundle-option-type')) {
                    bundleOptions[oidx].type = t.value;
                    if (t.value === 'select' || t.value === 'radio') {
                        bundleOptions[oidx].min_selections = 1;
                        bundleOptions[oidx].max_selections = 1;
                        var card = t.closest('.bundle-option-card');
                        if (card) {
                            card.querySelectorAll('.bundle-min-max-wrap').forEach(function(w) { w.style.display = 'none'; });
                            var minIn = card.querySelector('.bundle-option-min');
                            var maxIn = card.querySelector('.bundle-option-max');
                            if (minIn) minIn.value = '1';
                            if (maxIn) maxIn.value = '1';
                        }
                    } else {
                        var card = t.closest('.bundle-option-card');
                        if (card) card.querySelectorAll('.bundle-min-max-wrap').forEach(function(w) { w.style.display = ''; });
                    }
                }
                else if (t.classList.contains('bundle-option-min')) { bundleOptions[oidx].min_selections = t.value === '' ? null : parseInt(t.value, 10); }
                else if (t.classList.contains('bundle-option-max')) { bundleOptions[oidx].max_selections = t.value === '' ? null : parseInt(t.value, 10); }
                else if (t.classList.contains('bundle-selection-qty')) {
                    var pid = parseInt(t.getAttribute('data-product-id'), 10);
                    var sel = (bundleOptions[oidx].selections || []).find(function(s) { return s.product_id === pid; });
                    if (sel) sel.qty = Math.max(1, parseInt(t.value, 10) || 1);
                } else if (t.classList.contains('bundle-selection-price-delta')) {
                    var pid = parseInt(t.getAttribute('data-product-id'), 10);
                    var sel = (bundleOptions[oidx].selections || []).find(function(s) { return s.product_id === pid; });
                    if (sel) sel.price_delta = parseFloat(t.value) || 0;
                } else if (t.classList.contains('bundle-selection-default')) {
                    var pid = parseInt(t.getAttribute('data-product-id'), 10);
                    var sel = (bundleOptions[oidx].selections || []).find(function(s) { return s.product_id === pid; });
                    if (sel) sel.is_default = t.checked;
                }
                updateBundleOptionsInput();
            });
        }
    }

    function renderBundleOptions() {
        var container = document.getElementById('bundle-options-container');
        if (!container) return;
        var html = '';
        bundleOptions.forEach(function(opt, idx) {
            var title = (opt.title || '').replace(/</g, '&lt;').replace(/"/g, '&quot;');
            var desc = (opt.description || '').replace(/</g, '&lt;').replace(/"/g, '&quot;');
            var minVal = opt.min_selections !== null && opt.min_selections !== '' ? opt.min_selections : '';
            var maxVal = opt.max_selections !== null && opt.max_selections !== '' ? opt.max_selections : '';
            html += '<div class="border rounded p-3 mb-3 bg-white bundle-option-card" data-option-index="' + idx + '">';
            html += '<div class="row g-2 mb-2">';
            html += '<div class="col-md-4"><label class="form-label small">Option name</label><input type="text" class="form-control form-control-sm bundle-option-title" data-option-index="' + idx + '" value="' + title + '" placeholder="Option name"></div>';
            html += '<div class="col-md-4"><label class="form-label small">Description (storefront)</label><input type="text" class="form-control form-control-sm bundle-option-description" data-option-index="' + idx + '" value="' + desc + '" placeholder="Short description below title"></div>';
            var isSingleType = (opt.type === 'select' || opt.type === 'radio');
            var isOneOne = (minVal === 1 || minVal === '1') && (maxVal === 1 || maxVal === '1');
            if (isOneOne && opt.type === 'checkbox') { bundleOptions[idx].type = 'select'; isSingleType = true; }
            if (isSingleType) { minVal = 1; maxVal = 1; }
            html += '<div class="col-md-2"><label class="form-label small">Type</label><select class="form-select form-select-sm bundle-option-type" data-option-index="' + idx + '"><option value="select"' + (opt.type === 'select' ? ' selected' : '') + '>Single (select)</option><option value="radio"' + (opt.type === 'radio' ? ' selected' : '') + '>Single (radio)</option><option value="checkbox"' + (opt.type === 'checkbox' ? ' selected' : '') + '>Multiple (checkbox)</option></select></div>';
            html += '<div class="col-auto d-flex align-items-end"><div class="form-check"><input type="checkbox" class="form-check-input bundle-option-required" data-option-index="' + idx + '" id="bundle_opt_req_' + idx + '" ' + (opt.required ? 'checked' : '') + '><label class="form-check-label small" for="bundle_opt_req_' + idx + '">Required</label></div></div>';
            html += '<div class="col-md-1 bundle-min-max-wrap" style="' + (isSingleType ? 'display:none;' : '') + '"><label class="form-label small">Min</label><input type="number" class="form-control form-control-sm bundle-option-min" data-option-index="' + idx + '" value="' + minVal + '" min="0" placeholder="-"></div>';
            html += '<div class="col-md-1 bundle-min-max-wrap" style="' + (isSingleType ? 'display:none;' : '') + '"><label class="form-label small">Max</label><input type="number" class="form-control form-control-sm bundle-option-max" data-option-index="' + idx + '" value="' + maxVal + '" min="0" placeholder="-"></div>';
            html += '<div class="col d-flex align-items-end justify-content-end"><button type="button" class="btn btn-sm btn-danger bundle-remove-option-btn" data-option-index="' + idx + '">Remove option</button></div>';
            html += '</div>';
            html += '<div class="small text-muted mb-2">Products in this option</div>';
            html += '<div class="bundle-selections-list mb-2">';
            (opt.selections || []).forEach(function(s) {
                var name = (s.product_name || '').replace(/</g, '&lt;');
                var qty = Math.max(1, parseInt(s.qty, 10) || 1);
                var delta = parseFloat(s.price_delta) || 0;
                html += '<div class="d-flex align-items-center gap-2 p-2 border-bottom bundle-selection-row">';
                html += '<span class="flex-grow-1">' + name + ' (' + (s.product_sku || '') + ')</span>';
                html += '<label class="mb-0 small">Qty</label><input type="number" class="form-control form-control-sm bundle-selection-qty" style="width:60px;" min="1" data-option-index="' + idx + '" data-product-id="' + s.product_id + '" value="' + qty + '">';
                html += '<label class="mb-0 small">Price delta</label><input type="number" class="form-control form-control-sm bundle-selection-price-delta" style="width:70px;" step="0.01" data-option-index="' + idx + '" data-product-id="' + s.product_id + '" value="' + delta + '">';
                html += '<div class="form-check mb-0"><input type="checkbox" class="form-check-input bundle-selection-default" data-option-index="' + idx + '" data-product-id="' + s.product_id + '" ' + (s.is_default ? 'checked' : '') + '><label class="form-check-label small">Default</label></div>';
                html += '<button type="button" class="btn btn-sm btn-outline-danger bundle-remove-selection-btn" data-option-index="' + idx + '" data-product-id="' + s.product_id + '">Remove</button>';
                html += '</div>';
            });
            html += '</div>';
            html += '<button type="button" class="btn btn-secondary btn-sm bundle-add-product-btn" data-option-index="' + idx + '">Add product</button>';
            html += '</div>';
        });
        if (html === '') html = '<p class="text-muted small mb-0">No options yet. Click "Add option" to add a bundle option, then add products to each option.</p>';
        container.innerHTML = html;
        updateBundleOptionsInput();
    }

    function updateBundleOptionsInput() {
        var el = document.getElementById('bundle_options');
        if (el) el.value = JSON.stringify(bundleOptions);
    }

    function removeBundleOption(optionIndex) {
        bundleOptions.splice(optionIndex, 1);
        bundleOptions.forEach(function(o, i) { o.position = i; });
        updateBundleOptionsInput();
        renderBundleOptions();
    }

    function removeBundleSelection(optionIndex, productId) {
        var opt = bundleOptions[optionIndex];
        if (!opt || !opt.selections) return;
        opt.selections = opt.selections.filter(function(s) { return s.product_id !== productId; });
        updateBundleOptionsInput();
        renderBundleOptions();
    }

    /** Sync selected products to hidden form inputs. */
    function updateHiddenInputs() {
        var r = document.getElementById('related_product_ids');
        var u = document.getElementById('upsell_product_ids');
        var c = document.getElementById('crosssell_product_ids');
        var g = document.getElementById('grouped_product_ids');
        if (r) r.value = JSON.stringify((selectedProducts.related || []).map(function(p) { return p.id; }));
        if (u) u.value = JSON.stringify((selectedProducts.upsell || []).map(function(p) { return p.id; }));
        if (c) c.value = JSON.stringify((selectedProducts.crosssell || []).map(function(p) { return p.id; }));
        if (g) g.value = JSON.stringify((selectedProducts.grouped || []).map(function(p) { return { id: p.id, qty: Math.max(1, parseInt(p.qty, 10) || 1) }; }));
    }

    /** Sync store checkboxes to hidden store_ids input. */
    function updateStoreIdsInput() {
        var hidden = document.getElementById('store_ids');
        var form = document.getElementById('product-form');
        if (!hidden || !form) return;
        var ids = [];
        form.querySelectorAll('input[name="store_ids[]"]').forEach(function(cb) {
            if (cb.checked) {
                var id = parseInt(cb.value, 10);
                if (!isNaN(id)) ids.push(id);
            }
        });
        hidden.value = JSON.stringify(ids);
    }

    /* --- Category create modal (product form: add category from category dropdown) --- */
    var selectedParentCategoryId = null;
    var parentCategoryTreeData = [];

    function initializeCategoryCreateModal() {
        document.getElementById('add-category-btn')?.addEventListener('click', function() {
            var modal = new bootstrap.Modal(document.getElementById('categoryCreateModal'));
            modal.show();
            selectedParentCategoryId = null;
            var pi = document.getElementById('category-parent-id');
            var pd = document.getElementById('category-parent-select-input');
            if (pi) pi.value = '';
            if (pd) { pd.value = ''; pd.placeholder = 'Select parent category...'; }
            initParentCategoryDropdown();
        });
        document.getElementById('save-category-btn')?.addEventListener('click', function() {
            var form = document.getElementById('category-create-form');
            var fd = new FormData(form);
            fetch(routes.categoriesStore || '', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.id) {
                        fetch(routes.categoriesTree || '').then(function(r) { return r.json(); }).then(function(d) {
                            categoryTreeData = d;
                            document.getElementById('category-tree-list').innerHTML = '';
                            selectedCategoryIds = [];
                            renderCategoryTree(d);
                            updateCategoryInput();
                        });
                        bootstrap.Modal.getInstance(document.getElementById('categoryCreateModal')).hide();
                        form.reset();
                        selectedParentCategoryId = null;
                        document.getElementById('category-parent-id').value = '';
                        document.getElementById('category-parent-select-input').value = '';
                        document.getElementById('category-parent-select-input').placeholder = 'Select parent category...';
                    }
                })
                .catch(function(e) { console.error('Error creating category:', e); });
        });
    }

    function initParentCategoryDropdown() {
        var treeUrl = routes.categoriesTree || '';
        if (!treeUrl) return;
        fetch(treeUrl)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                parentCategoryTreeData = data;
                var list = document.getElementById('category-parent-tree-list');
                if (!list) return;
                list.innerHTML = '';
                var none = document.createElement('div');
                none.className = 'category-parent-item';
                none.style.cssText = 'padding: 5px 0; display: flex; align-items: center; cursor: pointer;';
                none.innerHTML = '<input type="radio" class="category-parent-radio" name="parent_category_radio" value="" ' + (selectedParentCategoryId === null ? 'checked' : '') + ' style="margin-right: 8px;"><span class="category-parent-name" style="flex: 1;">None (Root Category)</span>';
                none.addEventListener('click', function(e) {
                    if (e.target.type !== 'radio') { none.querySelector('.category-parent-radio').checked = true; selectParentCategory(null); }
                });
                none.querySelector('.category-parent-radio').addEventListener('change', function() {
                    if (this.checked) selectParentCategory(null);
                });
                list.appendChild(none);
                function renderParent(cats, lvl, cont) {
                    lvl = lvl || 0;
                    cont = cont || list;
                    (cats || []).forEach(function(c) {
                        var hasCh = c.children && c.children.length > 0;
                        var sel = selectedParentCategoryId === parseInt(c.id, 10);
                        var indent = lvl * 20;
                        var row = document.createElement('div');
                        row.className = 'category-parent-item';
                        row.style.cssText = 'padding: 5px 0; padding-left: ' + indent + 'px; display: flex; align-items: center; cursor: pointer;';
                        row.dataset.categoryId = c.id;
                        var ch = hasCh ? '<span class="category-parent-chevron" style="margin-right: 5px; width: 16px; display: inline-block; text-align: center; cursor: pointer;"><i class="fas fa-chevron-down"></i></span>' : '<span style="margin-right: 5px; width: 16px; display: inline-block;"></span>';
                        row.innerHTML = ch + '<input type="radio" class="category-parent-radio" name="parent_category_radio" value="' + c.id + '" ' + (sel ? 'checked' : '') + ' style="margin-right: 8px;"><span class="category-parent-name" style="flex: 1;">' + (c.text || '').replace(/</g, '&lt;') + '</span>';
                        cont.appendChild(row);
                        if (hasCh) {
                            row.querySelector('.category-parent-chevron').addEventListener('click', function(ev) {
                                ev.stopPropagation();
                                var childDiv = document.getElementById('parent-cat-children-' + c.id);
                                if (childDiv) {
                                    var vis = childDiv.style.display !== 'none';
                                    childDiv.style.display = vis ? 'none' : 'block';
                                    var icon = row.querySelector('.category-parent-chevron i');
                                    if (icon) icon.className = vis ? 'fas fa-chevron-down' : 'fas fa-chevron-up';
                                }
                            });
                            var childCont = document.createElement('div');
                            childCont.className = 'category-parent-children';
                            childCont.id = 'parent-cat-children-' + c.id;
                            childCont.dataset.parentId = c.id;
                            childCont.style.display = 'none';
                            cont.appendChild(childCont);
                            renderParent(c.children, lvl + 1, childCont);
                        }
                        row.querySelector('.category-parent-radio').addEventListener('change', function() {
                            if (this.checked) selectParentCategory(parseInt(this.value, 10));
                        });
                        row.addEventListener('click', function(ev) {
                            if (ev.target.type !== 'radio' && !ev.target.closest('.category-parent-chevron')) {
                                row.querySelector('.category-parent-radio').checked = true;
                                selectParentCategory(parseInt(row.querySelector('.category-parent-radio').value, 10));
                            }
                        });
                    });
                }
                renderParent(data);
                var input = document.getElementById('category-parent-select-input');
                var dropdown = document.getElementById('category-parent-dropdown');
                if (input && dropdown) {
                    function syncW() { dropdown.style.width = input.offsetWidth + 'px'; }
                    syncW();
                    input.addEventListener('click', function() { syncW(); dropdown.classList.toggle('show'); dropdown.style.display = dropdown.classList.contains('show') ? 'block' : 'none'; });
                    document.getElementById('category-parent-search')?.addEventListener('input', function() {
                        var term = this.value.toLowerCase();
                        document.querySelectorAll('.category-parent-item').forEach(function(i) {
                            var n = (i.querySelector('.category-parent-name') || {}).textContent.toLowerCase() || '';
                            i.style.display = n.indexOf(term) >= 0 ? 'flex' : 'none';
                        });
                    });
                    document.getElementById('category-parent-done-btn')?.addEventListener('click', function() {
                        dropdown.classList.remove('show');
                        dropdown.style.display = 'none';
                    });
                    document.addEventListener('click', function(e) {
                        if (!input.contains(e.target) && !dropdown.contains(e.target)) {
                            dropdown.classList.remove('show');
                            dropdown.style.display = 'none';
                        }
                    });
                }
            })
            .catch(function(e) { console.error('Error loading parent categories:', e); });
    }

    function selectParentCategory(categoryId) {
        selectedParentCategoryId = categoryId;
        var hi = document.getElementById('category-parent-id');
        var di = document.getElementById('category-parent-select-input');
        if (hi) hi.value = categoryId || '';
        if (di) {
            if (categoryId === null) { di.value = ''; di.placeholder = 'Select parent category...'; }
            else {
                function findName(id, cats) {
                    for (var i = 0; i < (cats || []).length; i++) {
                        if (parseInt(cats[i].id, 10) === id) return cats[i].text;
                        if (cats[i].children) { var f = findName(id, cats[i].children); if (f) return f; }
                    }
                    return null;
                }
                di.value = findName(categoryId, parentCategoryTreeData) || '';
            }
        }
        document.querySelectorAll('.category-parent-radio').forEach(function(r) {
            r.checked = (r.value === String(categoryId) || (categoryId === null && r.value === ''));
        });
    }

    /* --- Country dropdown (manufacture) --- */
    function initializeCountryDropdown() {
        var input = document.getElementById('country-select-input');
        var dropdown = document.getElementById('country-dropdown');
        var hidden = document.getElementById('country_of_manufacture');
        if (!input || !dropdown || !hidden) return;
        function syncW() { dropdown.style.width = input.offsetWidth + 'px'; }
        syncW();
        window.addEventListener('resize', syncW);
        input.addEventListener('click', function() {
            syncW();
            dropdown.classList.toggle('show');
            dropdown.style.display = dropdown.classList.contains('show') ? 'block' : 'none';
        });
        document.getElementById('country-search')?.addEventListener('input', function() {
            var term = this.value.toLowerCase();
            document.querySelectorAll('.country-item').forEach(function(i) {
                var n = (i.querySelector('.country-name') || {}).textContent.toLowerCase() || '';
                i.style.display = n.indexOf(term) >= 0 ? 'flex' : 'none';
            });
        });
        document.querySelectorAll('.country-item').forEach(function(item) {
            item.addEventListener('click', function() {
                var code = this.dataset.countryCode || '';
                var name = (this.querySelector('.country-name') || {}).textContent || '';
                hidden.value = code;
                input.value = code ? name : '';
                input.placeholder = code ? '' : 'Select Country...';
                document.querySelectorAll('.country-item').forEach(function(i) { i.classList.remove('selected'); });
                this.classList.add('selected');
                dropdown.classList.remove('show');
                dropdown.style.display = 'none';
            });
        });
        document.getElementById('country-done-btn')?.addEventListener('click', function() {
            dropdown.classList.remove('show');
            dropdown.style.display = 'none';
        });
        document.addEventListener('click', function(e) {
            if (!input.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.remove('show');
                dropdown.style.display = 'none';
            }
        });
    }

    /* --- AJAX form submission --- */
    function initializeAJAXForm() {
        var form = document.getElementById('product-form');
        if (!form) return;
        form.addEventListener('submit', function(e) {
            if (typeof selectedCategoryIds !== 'undefined' && (!selectedCategoryIds || selectedCategoryIds.length === 0)) {
                e.preventDefault();
                var catInput = document.getElementById('category-select-input');
                if (catInput) {
                    catInput.classList.add('is-invalid');
                    catInput.focus();
                }
                var msg = (cfg.messages && cfg.messages.categoryRequired) || 'At least one category is required.';
                if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: msg, showConfirmButton: false, timer: 4000 });
                else alert(msg);
                return;
            }
            var priceEl = document.getElementById('price');
            var specialEl = document.getElementById('special_price');
            if (priceEl && specialEl) {
                var price = parseFloat(priceEl.value) || 0;
                var special = specialEl.value === '' ? null : parseFloat(specialEl.value);
                if (special !== null && special > price) {
                    e.preventDefault();
                    specialEl.classList.add('is-invalid');
                    document.getElementById('special_price_error').style.display = 'block';
                    specialEl.focus();
                    if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: (cfg.messages && cfg.messages.specialPriceError) || 'Special Price must be less than or equal to Price.', showConfirmButton: false, timer: 4000 });
                    return;
                }
            }
            var weightEl = document.getElementById('weight');
            var unitEl = document.getElementById('unit_of_measure_id');
            if (weightEl && unitEl) {
                var w = weightEl.value === '' ? null : parseFloat(weightEl.value);
                var hasWeight = w !== null && !isNaN(w) && w > 0;
                var hasUnit = unitEl.value !== null && unitEl.value !== '';
                if (hasWeight && !hasUnit) {
                    e.preventDefault();
                    unitEl.classList.add('is-invalid');
                    var uErr = document.getElementById('unit_of_measure_error');
                    if (uErr) uErr.style.display = 'block';
                    unitEl.focus();
                    if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: (cfg.messages && cfg.messages.weightRequiresUnit) || 'Please select a unit when Weight is entered.', showConfirmButton: false, timer: 4000 });
                    return;
                }
            }
            e.preventDefault();

            var skuInputEl = document.getElementById('sku');
            var newSku = skuInputEl && skuInputEl.value ? skuInputEl.value.trim() : '';
            if (newSku && productSkuLastAvailable === false) {
                var skuTakenMsg = (cfg.productSkuMessages && cfg.productSkuMessages.skuTaken) || 'This SKU is already in use.';
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: skuTakenMsg });
                else alert(skuTakenMsg);
                if (skuInputEl) skuInputEl.focus();
                return;
            }

            var slugInputEl = document.getElementById('url_key');
            var newSlug = slugInputEl && slugInputEl.value ? slugInputEl.value.trim() : '';
            if (newSlug && productSlugLastAvailable === false) {
                var slugTakenMsg = (cfg.productSlugMessages && cfg.productSlugMessages.slugTaken) || 'Slug taken';
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: slugTakenMsg });
                else alert(slugTakenMsg);
                if (slugInputEl) slugInputEl.focus();
                return;
            }

            var originalSlug = (cfg.productSlug || '').trim();
            var slugChanged = isEdit && originalSlug !== '' && newSlug !== '' && originalSlug !== newSlug;
            var redirectMessages = cfg.redirectMessages || {};

            function doSubmit(createRedirect) {
                var redirectInput = document.getElementById('product-create-redirect');
                if (redirectInput) redirectInput.value = createRedirect ? '1' : '0';
                if (typeof updateCategoryInput === 'function') updateCategoryInput();
                if (typeof updateHiddenInputs === 'function') updateHiddenInputs();
                if (typeof updateStoreIdsInput === 'function') updateStoreIdsInput();
                if (typeof $ !== 'undefined' && $.fn.summernote) {
                    var $desc = $('#description'), $short = $('#short_description');
                    if ($desc.data('summernote')) $desc.summernote('code', $desc.summernote('code'));
                    if ($short.data('summernote')) $short.summernote('code', $short.summernote('code'));
                }
                var fd = new FormData(form);
                fd.set('save_action', document.getElementById('save_action').value);
                var storeIds = [];
                form.querySelectorAll('input[name="store_ids[]"]').forEach(function(cb) {
                    if (cb.checked) {
                        var id = parseInt(cb.value, 10);
                        if (!isNaN(id)) storeIds.push(id);
                    }
                });
                fd.delete('store_ids[]');
                fd.delete('store_ids');
                fd.set('store_ids', JSON.stringify(storeIds));
                var storeIdsEl = document.getElementById('store_ids');
                if (storeIdsEl) storeIdsEl.value = JSON.stringify(storeIds);
                var desc = document.getElementById('description');
                var short = document.getElementById('short_description');
                if (desc) fd.set('description', desc.value);
                if (short) fd.set('short_description', short.value);
                if (isEdit && typeof syncImageMediaIdsInput === 'function') {
                    syncImageMediaIdsInput();
                }
                var imageIdsEl = document.getElementById('image_media_ids');
                if (imageIdsEl) {
                    fd.set('image_media_ids', imageIdsEl.value || '[]');
                }
                showPreloader();
                fetch(form.action, { method: form.method, body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                    .then(function(r) { return r.json().then(function(data) { return { ok: r.ok, status: r.status, data: data }; }); })
                    .then(function(res) {
                        setTimeout(function() {
                            if (res.ok && res.data && res.data.success) {
                                var msg = res.data.message || '';
                                if (res.data.redirect_created && res.data.redirect_from && res.data.redirect_to) {
                                    var redirectCreated = (redirectMessages.redirectCreated || 'Redirect created: /{from} → /{to}')
                                        .replace('{from}', res.data.redirect_from).replace('{to}', res.data.redirect_to);
                                    msg += '\n' + redirectCreated;
                                }
                                showSuccessMessage(msg);
                                if (res.data.redirect) {
                                    setTimeout(function() { window.location.href = res.data.redirect; }, 1000);
                                } else {
                                    if (res.data.sitemap_tip && typeof window.showSitemapTip === 'function') window.showSitemapTip();
                                    if (Array.isArray(res.data.store_ids)) {
                                        var ids = res.data.store_ids;
                                        form.querySelectorAll('input[name="store_ids[]"]').forEach(function(cb) {
                                            var id = parseInt(cb.value, 10);
                                            cb.checked = ids.indexOf(id) >= 0;
                                        });
                                        var storeIdsEl = document.getElementById('store_ids');
                                        if (storeIdsEl) storeIdsEl.value = JSON.stringify(ids);
                                    }
                                    if (typeof loadProductRevisions === 'function') loadProductRevisions(1, false);
                                }
                            } else {
                                var msg = (res.data && res.data.message) || 'An error occurred';
                                if (res.data && res.data.errors && res.data.errors.category_ids && res.data.errors.category_ids.length) {
                                    msg = res.data.errors.category_ids[0];
                                    var catInput = document.getElementById('category-select-input');
                                    if (catInput) catInput.classList.add('is-invalid');
                                }
                                showErrorMessage(msg);
                            }
                        }, 0);
                    })
                    .catch(function(err) {
                        setTimeout(function() { showErrorMessage('An error occurred: ' + (err && err.message)); }, 0);
                    })
                    .finally(hidePreloader);
            }

            if (slugChanged && typeof Swal !== 'undefined') {
                var escape = function(s) { return String(s || '').replace(/</g, '&lt;'); };
                var fromPath = 'product/' + escape(originalSlug);
                var toPath = 'product/' + escape(newSlug);
                Swal.fire({
                    icon: 'question',
                    title: redirectMessages.redirectConfirmTitle || 'Create 301 redirect?',
                    html: '<p>' + (redirectMessages.redirectConfirmText || 'URL will change. Create a 301 redirect from the old URL to the new one?') + '</p><p class="mt-3"><strong>' + (redirectMessages.redirectFrom || 'From') + ':</strong> /' + fromPath + '</p><p><strong>' + (redirectMessages.redirectTo || 'To') + ':</strong> /' + toPath + '</p>',
                    showCancelButton: true,
                    confirmButtonText: redirectMessages.redirectYes || 'Yes, create redirect',
                    cancelButtonText: redirectMessages.redirectNo || 'No'
                }).then(function(result) {
                    if (result.isConfirmed) doSubmit(true);
                    else if (result.dismiss === Swal.DismissReason.cancel) doSubmit(false);
                });
                return;
            }
            if (slugChanged && typeof Swal === 'undefined') {
                if (confirm((redirectMessages.redirectConfirmText || 'Create 301 redirect?') + '\n/product/' + originalSlug + ' → /product/' + newSlug)) {
                    doSubmit(true);
                } else {
                    doSubmit(false);
                }
                return;
            }
            doSubmit(true);
        });
    }

    /** Show fullscreen preloader overlay. */
    function showPreloader() {
        var el = document.getElementById('form-preloader');
        if (!el) {
            el = document.createElement('div');
            el.id = 'form-preloader';
            el.className = 'position-fixed top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center';
            el.style.backgroundColor = 'rgba(0,0,0,0.5)';
            el.style.zIndex = '9999';
            el.innerHTML = '<div class="spinner-border text-light" role="status"><span class="visually-hidden">Loading...</span></div>';
            document.body.appendChild(el);
        }
        el.style.display = 'flex';
    }

    /** Remove preloader overlay. */
    function hidePreloader() {
        var el = document.getElementById('form-preloader');
        if (el) el.remove();
    }

    /** Show success toast (Swal or alert). */
    function showSuccessMessage(msg) {
        if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: msg, showConfirmButton: false, timer: 3000, timerProgressBar: true });
        else alert(msg);
    }

    /** Show error toast (Swal or alert). */
    function showErrorMessage(msg) {
        if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: msg, showConfirmButton: false, timer: 4000, timerProgressBar: true });
        else alert(msg);
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.actions-split')) document.querySelectorAll('.actions-split').forEach(function(el) { el.classList.remove('show'); });
    });

    document.addEventListener('change', function(e) {
        if (e.target && e.target.classList && e.target.classList.contains('store-checkbox') && typeof updateStoreIdsInput === 'function') updateStoreIdsInput();
    });

    function addBundleOption() {
        var container = document.getElementById('bundle-options-container');
        if (!container) return;
        bundleOptions.push({
            title: '',
            description: '',
            type: 'select',
            required: false,
            min_selections: null,
            max_selections: null,
            position: bundleOptions.length,
            selections: []
        });
        updateBundleOptionsInput();
        renderBundleOptions();
    }

    /* --- Product History (revisions & revert) --- */
    var productHistoryT = (cfg.productHistoryTranslations || {});
    var productRevisionsPage = 1;
    var productRevisionsHasMore = false;

    function escapeHtmlProduct(s) {
        if (s == null) return '';
        var div = document.createElement('div');
        div.textContent = s;
        return div.innerHTML;
    }

    function formatProductDiffValue(v) {
        if (v === null || v === undefined || v === '') return '—';
        if (typeof v === 'boolean') return v ? 'Yes' : 'No';
        return String(v);
    }

    var revisionViewDataMap = {};
    function buildProductDiffHtml(props, revisionId, viewDataMap) {
        if (!props || !props.old || !props.old.main) return '';
        var map = viewDataMap || revisionViewDataMap;
        var oldMain = props.old.main || {};
        var newMain = (props.attributes || {}).main || {};
        var labels = { name: 'Name', sku: 'SKU', price: 'Price', special_price: 'Special price', enabled: 'Enabled', stock_status: 'Stock status', description: 'Description', short_description: 'Short description', meta_title: 'Meta title', meta_description: 'Meta description', weight: 'Weight', visibility: 'Visibility', brand_id: 'Brand', brand_name: 'Brand', supplier_id: 'Supplier', supplier_sku: 'Supplier SKU', supplier_product_url: 'Supplier product URL', supplier_price: 'Supplier price', supplier_price_updated_at: 'Supplier price updated', supplier_last_scraped_at: 'Supplier last scraped', manufacturer_code: 'Manufacturer code', manufacturer_product_name: 'Manufacturer product name' };
        var keys = ['name', 'sku', 'price', 'special_price', 'enabled', 'stock_status', 'meta_title', 'meta_description', 'weight', 'visibility', 'description', 'short_description', 'supplier_sku', 'supplier_product_url', 'supplier_price', 'supplier_price_updated_at', 'supplier_last_scraped_at', 'manufacturer_code', 'manufacturer_product_name'];
        var parts = [];
        function trunc(s, max) { s = String(s || ''); return s.length > (max || 80) ? s.substring(0, max) + '…' : s; }
        keys.forEach(function(k) {
            if (oldMain[k] !== undefined && String(oldMain[k]) !== String(newMain[k])) {
                var label = labels[k] || k;
                var oldVal = (k === 'description' || k === 'short_description') ? trunc(oldMain[k], 80) : formatProductDiffValue(oldMain[k]);
                var newVal = (k === 'description' || k === 'short_description') ? trunc(newMain[k], 80) : formatProductDiffValue(newMain[k]);
                var viewLink = '';
                if ((k === 'description' || k === 'short_description') && revisionId) {
                    var key = 'rev-' + revisionId + '-' + k;
                    map[key] = { old: String(oldMain[k] || ''), new: String(newMain[k] || ''), label: label };
                    viewLink = ' <a href="#" class="revision-view-full small ms-1" data-key="' + escapeHtmlProduct(key) + '">' + escapeHtmlProduct(productHistoryT.viewFull || 'View full') + '</a>';
                }
                parts.push('<div class="small mt-1"><strong>' + label + ':</strong> <span class="text-danger">' + escapeHtmlProduct(oldVal) + '</span> → <span class="text-success">' + escapeHtmlProduct(newVal) + '</span>' + viewLink + '</div>');
            }
        });
        if (String(oldMain.brand_id || '') !== String(newMain.brand_id || '')) {
            var oldBrand = oldMain.brand_name || (oldMain.brand_id != null ? 'ID ' + oldMain.brand_id : '—');
            var newBrand = newMain.brand_name || (newMain.brand_id != null ? 'ID ' + newMain.brand_id : '—');
            parts.push('<div class="small mt-1"><strong>Brand:</strong> <span class="text-danger">' + escapeHtmlProduct(formatProductDiffValue(oldBrand)) + '</span> → <span class="text-success">' + escapeHtmlProduct(formatProductDiffValue(newBrand)) + '</span></div>');
        }
        if (String(oldMain.supplier_id || '') !== String(newMain.supplier_id || '')) {
            var oldSupplier = oldMain.supplier_name || (oldMain.supplier_id != null ? 'ID ' + oldMain.supplier_id : '—');
            var newSupplier = newMain.supplier_name || (newMain.supplier_id != null ? 'ID ' + newMain.supplier_id : '—');
            parts.push('<div class="small mt-1"><strong>Supplier:</strong> <span class="text-danger">' + escapeHtmlProduct(formatProductDiffValue(oldSupplier)) + '</span> → <span class="text-success">' + escapeHtmlProduct(formatProductDiffValue(newSupplier)) + '</span></div>');
        }
        if (String(oldMain.unit_of_measure_id || '') !== String(newMain.unit_of_measure_id || '')) {
            var oldUnit = oldMain.unit_name || (oldMain.unit_of_measure_id != null ? 'ID ' + oldMain.unit_of_measure_id : '—');
            var newUnit = newMain.unit_name || (newMain.unit_of_measure_id != null ? 'ID ' + newMain.unit_of_measure_id : '—');
            parts.push('<div class="small mt-1"><strong>Unit:</strong> <span class="text-danger">' + escapeHtmlProduct(formatProductDiffValue(oldUnit)) + '</span> → <span class="text-success">' + escapeHtmlProduct(formatProductDiffValue(newUnit)) + '</span></div>');
        }
        if (String(oldMain.country_of_manufacture || '') !== String(newMain.country_of_manufacture || '')) {
            var oldCountry = oldMain.country_name || oldMain.country_of_manufacture || '—';
            var newCountry = newMain.country_name || newMain.country_of_manufacture || '—';
            parts.push('<div class="small mt-1"><strong>Country of Manufacture:</strong> <span class="text-danger">' + escapeHtmlProduct(formatProductDiffValue(oldCountry)) + '</span> → <span class="text-success">' + escapeHtmlProduct(formatProductDiffValue(newCountry)) + '</span></div>');
        }
        function normStoreIds(arr) {
            if (!arr) return [];
            var a = Array.isArray(arr) ? arr : (typeof arr === 'number' ? [arr] : []);
            return a.map(function(x) { return typeof x === 'object' && x && (x.id != null) ? (typeof x.id === 'number' ? x.id : parseInt(x.id, 10)) : (typeof x === 'number' ? x : parseInt(x, 10)); }).filter(function(id) { return !isNaN(id); }).sort();
        }
        var oldStoreIds = normStoreIds(props.old && props.old.store_ids);
        var newStoreIds = normStoreIds((props.attributes || {}).store_ids);
        var oldStoreKey = oldStoreIds.join(',');
        var newStoreKey = newStoreIds.join(',');
        if (oldStoreKey !== newStoreKey) {
            var oldStoreNames = props.old.store_names || (props.attributes || {}).store_names || {};
            var newStoreNames = (props.attributes || {}).store_names || props.old.store_names || {};
            var oldStoreStr = oldStoreIds.length ? oldStoreIds.map(function(id) { return oldStoreNames[id] || newStoreNames[id] || ('ID ' + id); }).join(', ') : '—';
            var newStoreStr = newStoreIds.length ? newStoreIds.map(function(id) { return newStoreNames[id] || oldStoreNames[id] || ('ID ' + id); }).join(', ') : '—';
            parts.push('<div class="small mt-1"><strong>Websites:</strong> <span class="text-danger">' + escapeHtmlProduct(oldStoreStr) + '</span> → <span class="text-success">' + escapeHtmlProduct(newStoreStr) + '</span></div>');
        }
        var oldCatIds = (props.old.category_ids || []).map(function(x) { return (typeof x === 'object' && x && x.id) ? x.id : x; }).sort();
        var newCatIds = ((props.attributes || {}).category_ids || []).map(function(x) { return (typeof x === 'object' && x && x.id) ? x.id : x; }).sort();
        var oldCatKey = oldCatIds.join(',');
        var newCatKey = newCatIds.join(',');
        if (oldCatKey !== newCatKey) {
            var oldNames = props.old.category_names || {};
            var newNames = (props.attributes || {}).category_names || {};
            var oldCatStr = oldCatIds.length ? oldCatIds.map(function(id) { return oldNames[id] || ('ID ' + id); }).join(', ') : '—';
            var newCatStr = newCatIds.length ? newCatIds.map(function(id) { return newNames[id] || ('ID ' + id); }).join(', ') : '—';
            parts.push('<div class="small mt-1"><strong>Categories:</strong> <span class="text-danger">' + escapeHtmlProduct(oldCatStr) + '</span> → <span class="text-success">' + escapeHtmlProduct(newCatStr) + '</span></div>');
        }
        function extractRelIds(arr) { return (Array.isArray(arr) ? arr : []).map(function(x) { return (typeof x === 'object' && x && x.id) ? x.id : x; }).filter(function(id) { return id != null; }); }
        var relLabels = { related_product_ids: 'Related products', upsell_product_ids: 'Up-sell products', crosssell_product_ids: 'Cross-sell products' };
        ['related_product_ids', 'upsell_product_ids', 'crosssell_product_ids'].forEach(function(key) {
            var oldIds = extractRelIds(props.old[key]).sort();
            var newIds = extractRelIds((props.attributes || {})[key]).sort();
            var oldKey = oldIds.join(',');
            var newKey = newIds.join(',');
            if (oldKey !== newKey) {
                var namesKey = key.replace('_ids', '_names');
                var oldNames = props.old[namesKey] || (props.attributes || {})[namesKey] || {};
                var newNames = (props.attributes || {})[namesKey] || props.old[namesKey] || {};
                var oldStr = oldIds.length ? oldIds.map(function(id) { return oldNames[id] || newNames[id] || ('ID ' + id); }).join(', ') : '—';
                var newStr = newIds.length ? newIds.map(function(id) { return newNames[id] || oldNames[id] || ('ID ' + id); }).join(', ') : '—';
                var label = relLabels[key] || key;
                parts.push('<div class="small mt-1"><strong>' + label + ':</strong> <span class="text-danger">' + escapeHtmlProduct(oldStr) + '</span> → <span class="text-success">' + escapeHtmlProduct(newStr) + '</span></div>');
            }
        });
        if (props.old.slug !== undefined && String(props.old.slug || '') !== String((props.attributes || {}).slug || '')) {
            parts.push('<div class="small mt-1"><strong>Slug:</strong> <span class="text-danger">' + escapeHtmlProduct(props.old.slug || '—') + '</span> → <span class="text-success">' + escapeHtmlProduct((props.attributes || {}).slug || '—') + '</span></div>');
        }
        var oldImgIds = Array.isArray(props.old.image_media_ids) ? props.old.image_media_ids : [];
        var newImgIds = Array.isArray((props.attributes || {}).image_media_ids) ? (props.attributes || {}).image_media_ids : [];
        var oldImgKey = oldImgIds.join(',');
        var newImgKey = newImgIds.join(',');
        if (oldImgKey !== newImgKey) {
            var oldImgCnt = oldImgIds.length;
            var newImgCnt = newImgIds.length;
            var oldImgStr = oldImgCnt ? oldImgCnt + ' ' + (oldImgCnt === 1 ? 'image' : 'images') : 'none';
            var newImgStr = newImgCnt ? newImgCnt + ' ' + (newImgCnt === 1 ? 'image' : 'images') : 'none';
            parts.push('<div class="small mt-1"><strong>Images:</strong> <span class="text-danger">' + escapeHtmlProduct(oldImgStr) + '</span> → <span class="text-success">' + escapeHtmlProduct(newImgStr) + '</span></div>');
        }
        var oldPrim = props.old.primary_image_id;
        var newPrim = (props.attributes || {}).primary_image_id;
        if (String(oldPrim || '') !== String(newPrim || '')) {
            parts.push('<div class="small mt-1"><strong>Primary image:</strong> changed</div>');
        }
        return parts.length ? '<div class="mt-1 revision-diff">' + parts.join('') + '</div>' : '';
    }

    function appendProductRevisionsItems(listEl, revisions) {
        var revertUrlTemplate = routes.productsRevert || '';
        revisions.forEach(function(r) {
            var item = document.createElement('div');
            item.className = 'list-group-item d-flex justify-content-between align-items-start py-2 px-3 gap-2';
            var desc = (r.description || 'Updated');
            var date = r.created_at ? new Date(r.created_at).toLocaleString() : '';
            var diffHtml = buildProductDiffHtml(r.properties || {}, r.id, revisionViewDataMap);
            var canRevert = r.properties && r.properties.old && r.properties.old.main;
            var actionHtml = '';
            if (canRevert && revertUrlTemplate) {
                var rUrl = revertUrlTemplate.replace('__ACTIVITY_ID__', String(r.id));
                actionHtml = '<div class="flex-shrink-0"><button type="button" class="btn btn-sm btn-light-primary revision-revert-btn" data-revert-url="' + escapeHtmlProduct(rUrl) + '" title="' + (productHistoryT.revertToRevision || 'Revert') + '">' + (productHistoryT.revertToRevision || 'Revert') + '</button></div>';
            }
            item.innerHTML = '<div class="me-auto flex-grow-1 min-w-0"><small class="fw-semibold">' + escapeHtmlProduct(desc) + '</small><br><span class="text-muted small">' + escapeHtmlProduct(r.causer_name || '') + ' · ' + escapeHtmlProduct(date) + '</span>' + diffHtml + '</div>' + actionHtml;
            listEl.appendChild(item);
        });
        listEl.querySelectorAll('.revision-revert-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                var url = btn.getAttribute('data-revert-url');
                if (!url) return;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: productHistoryT.revertToRevision || 'Revert',
                        text: 'Restore product to this version?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: productHistoryT.revertToRevision || 'Revert',
                        cancelButtonText: productHistoryT.cancel || 'Cancel'
                    }).then(function(result) {
                        if (result.isConfirmed) doProductRevert(url, listEl);
                    });
                } else if (confirm(productHistoryT.revertToRevision || 'Revert to this version?')) {
                    doProductRevert(url, listEl);
                }
            });
        });
    }

    function setupRevisionViewFullHandler() {
        var listEl = document.getElementById('product-revisions-list');
        if (!listEl || listEl.dataset.revisionViewHandlerSetup) return;
        listEl.dataset.revisionViewHandlerSetup = '1';
        listEl.addEventListener('click', function(e) {
            var btn = e.target.closest('.revision-view-full');
            if (!btn || e.defaultPrevented) return;
            e.preventDefault();
            var key = btn.getAttribute('data-key');
            var data = revisionViewDataMap[key];
            if (!data) return;
            var modal = document.getElementById('revision-content-modal');
            var titleEl = document.getElementById('revision-content-modal-title');
            var oldEl = document.getElementById('revision-content-old');
            var newEl = document.getElementById('revision-content-new');
            if (!modal || !oldEl || !newEl) return;
            if (titleEl) titleEl.textContent = (data.label || 'Content') + ' – ' + (productHistoryT.revisionContentPreview || 'Preview');
            oldEl.innerHTML = data.old ? data.old : '<span class="text-muted">—</span>';
            newEl.innerHTML = data.new ? data.new : '<span class="text-muted">—</span>';
            var bsModal = window.bootstrap && window.bootstrap.Modal ? new window.bootstrap.Modal(modal) : null;
            if (bsModal) bsModal.show(); else if (typeof $ !== 'undefined' && $.fn.modal) $(modal).modal('show');
        });
    }

    function doProductRevert(url, listEl) {
        fetch(url, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json' },
            body: JSON.stringify({})
        })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res.reverted) {
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'success', title: productHistoryT.revertRevisionSuccess || 'Product reverted', timer: 2000, showConfirmButton: false });
                    else alert(productHistoryT.revertRevisionSuccess || 'Product reverted');
                    window.location.reload();
                } else {
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: res.message || productHistoryT.revertNoData });
                    else alert(res.message || productHistoryT.revertNoData);
                }
            })
            .catch(function() {
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: productHistoryT.saveError || 'Error' });
                else alert(productHistoryT.saveError || 'Error');
            });
    }

    function loadProductRevisions(page, append) {
        var listEl = document.getElementById('product-revisions-list');
        var revisionsUrl = routes.productsRevisions;
        if (!listEl || !revisionsUrl) return;
        var url = revisionsUrl + (revisionsUrl.indexOf('?') >= 0 ? '&' : '?') + 'page=' + (page || 1) + '&per_page=10';
        if (!append) {
            listEl.innerHTML = '<p class="text-muted small mb-0 py-2">' + (productHistoryT.loading || 'Loading...') + '</p>';
        } else {
            var loadMoreWrap = document.getElementById('product-revisions-load-more');
            if (loadMoreWrap) loadMoreWrap.innerHTML = '<span class="text-muted small">' + (productHistoryT.loading || 'Loading...') + '</span>';
        }
        fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function(r) { return r.json().then(function(data) { return { ok: r.ok, status: r.status, data: data }; }); })
            .then(function(res) {
                if (!res.ok) {
                    if (!append) {
                        listEl.innerHTML = '';
                        var errEl = document.createElement('p');
                        errEl.className = 'text-muted small mb-0';
                        errEl.textContent = (res.data && res.data.message) || 'Error loading history';
                        listEl.appendChild(errEl);
                    }
                    return;
                }
                var revisions = (res.data && res.data.revisions) || [];
                var meta = (res.data && res.data.meta) || {};
                productRevisionsHasMore = meta.has_more === true;
                productRevisionsPage = meta.page || page || 1;
                if (!append) listEl.innerHTML = '';
                if (!append && revisions.length === 0) {
                    var emptyEl = document.createElement('p');
                    emptyEl.className = 'text-muted small mb-0';
                    emptyEl.textContent = productHistoryT.noRevisionsYet || 'No changes recorded yet.';
                    listEl.appendChild(emptyEl);
                } else if (revisions.length > 0) {
                    var loadMoreWrap = document.getElementById('product-revisions-load-more');
                    if (loadMoreWrap) loadMoreWrap.remove();
                    appendProductRevisionsItems(listEl, revisions);
                    if (productRevisionsHasMore) {
                        var wrap = document.createElement('div');
                        wrap.className = 'list-group-item border-0 py-2';
                        wrap.id = 'product-revisions-load-more';
                        wrap.innerHTML = '<button type="button" class="btn btn-sm btn-light-primary w-100" id="product-revisions-load-more-btn">' + (productHistoryT.loadMore || 'Load more') + '</button>';
                        listEl.appendChild(wrap);
                        document.getElementById('product-revisions-load-more-btn').onclick = function() {
                            loadProductRevisions(productRevisionsPage + 1, true);
                        };
                    }
                }
            })
            .catch(function() {
                if (!append) {
                    listEl.innerHTML = '';
                    var errEl = document.createElement('p');
                    errEl.className = 'text-muted small mb-0';
                    errEl.textContent = productHistoryT.saveError || 'Error loading history';
                    listEl.appendChild(errEl);
                }
            });
    }

    function initializeProductHistory() {
        var sectionBtn = document.querySelector('#productHistorySection');
        var listEl = document.getElementById('product-revisions-list');
        if (!sectionBtn || !listEl) return;
        setupRevisionViewFullHandler();
        var collapseEl = document.getElementById('productHistorySection');
        if (collapseEl) {
            collapseEl.addEventListener('shown.bs.collapse', function() {
                loadProductRevisions(1, false);
            }, { once: false });
        }
    }

    window.ProductForm = {
        removeImagePreview: removeImagePreview,
        setPrimaryImagePreview: setPrimaryImagePreview,
        deleteImage: deleteImage,
        setPrimaryImage: setPrimaryImage,
        removeProduct: removeProduct,
        removeBundleOption: removeBundleOption,
        removeBundleSelection: removeBundleSelection,
        addBundleOption: addBundleOption,
        clearNewProductType: function() {
            var typeEl = document.getElementById('new_product_type');
            if (typeEl) { typeEl.value = ''; }
        },
        saveAndStay: function() {
            ProductForm.clearNewProductType();
            document.getElementById('save_action').value = 'save_and_stay';
            document.getElementById('product-form').dispatchEvent(new Event('submit'));
        },
        saveToIndex: function() {
            ProductForm.clearNewProductType();
            document.getElementById('save_action').value = 'save';
            document.getElementById('product-form').dispatchEvent(new Event('submit'));
        },
        saveAndNew: function(type) {
            document.getElementById('save_action').value = 'save_and_new';
            var typeEl = document.getElementById('new_product_type');
            var formTypeEl = document.querySelector('#product-form [name="type"]');
            if (typeEl) {
                typeEl.value = type || (formTypeEl && formTypeEl.value) || 'simple';
            }
            document.getElementById('product-form').dispatchEvent(new Event('submit'));
        },
        saveAndDuplicate: function() {
            ProductForm.clearNewProductType();
            document.getElementById('save_action').value = 'save_and_duplicate';
            document.getElementById('product-form').dispatchEvent(new Event('submit'));
        },
        saveAndClose: function() {
            ProductForm.clearNewProductType();
            document.getElementById('save_action').value = 'save_and_close';
            document.getElementById('product-form').dispatchEvent(new Event('submit'));
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
