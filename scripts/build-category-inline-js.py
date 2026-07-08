#!/usr/bin/env python3
"""Build storefront-category-inline-edit.js from product editor sources."""
from pathlib import Path

root = Path(__file__).resolve().parents[1]
product = (root / "Modules/Catalog/resources/assets/js/storefront-product-editor.js").read_text(encoding="utf-8")
start = product.index("const SF_BLOCK_SELECTOR")
end = product.index("    function bindEvents()")
chunk = product[start:end]

header = '''/**
 * Storefront category inline edit (scalar fields + description blocks).
 * Loaded after storefront-category-editor.js; expects window.SfCategoryEditor.
 */
(function () {
    'use strict';

    const cfg = window.SfCategoryEditor;
    if (!cfg || !cfg.urls) {
        return;
    }

    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const i18n = cfg.i18n || {};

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
                    throw new Error(res.message || i18n.error || 'Error');
                }
                return res;
            })
        );
    }

    function quickUpdate(data) {
        return apiJson(cfg.urls.quickUpdate, 'PATCH', data);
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
        const match = url.match(/\\/storage\\/[^\\s"'?#]*/);
        return match ? match[0] : url;
    }

    function uploadImgToEditor(targetId) {
        return function (files) {
            if (!cfg.urls.mediaUpload) {
                return;
            }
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

    const SUMMERNOTE_TOOLBAR_BLOCK = [
        ['style', ['style', 'bold', 'italic', 'underline', 'clear']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['insert', ['link']],
        ['view', ['codeview']],
    ];

'''

footer = '''
    function initCategoryInlineEditors() {
        initFastBlockEdit();
        initScalarFieldEdit();
        showInlineEditHint();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCategoryInlineEditors);
    } else {
        initCategoryInlineEditors();
    }
})();
'''

# Category-specific patches
chunk = chunk.replace(
    "const SF_SCALAR_FIELD_LABELS = {\n        name: () => i18n.inlineEditFieldName || 'Product name',\n        sku: () => i18n.inlineEditFieldSku || 'SKU',\n        price: () => i18n.inlineEditFieldPrice || 'Regular price',\n        special_price: () => i18n.inlineEditFieldSpecialPrice || 'Sale price',\n    };",
    """const SF_SCALAR_FIELD_LABELS = {
        name: () => i18n.inlineEditFieldName || 'Category name',
        h1_override: () => i18n.inlineEditFieldH1 || 'Heading (H1)',
        featured_snippet_paragraph: () => i18n.inlineEditFieldSnippet || 'Featured snippet',
    };""",
)

chunk = chunk.replace(
    """    function formatStorefrontPrice(value) {
        const num = parseFloat(value);
        if (Number.isNaN(num)) {
            return String(value ?? '');
        }
        const cur = cfg.currency || '';
        return num.toFixed(2) + (cur ? ' ' + cur : '');
    }

""",
    "",
)

chunk = chunk.replace(
    """    function syncDrawerField(field, value) {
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

""",
    """    function syncDrawerField(field, value) {
        if (field === 'name') {
            const el = $('#sf-cat-drawer-name');
            if (el) {
                el.value = value;
            }
        } else if (field === 'h1_override') {
            const el = $('#sf-cat-drawer-h1');
            if (el) {
                el.value = value;
            }
        } else if (field === 'featured_snippet_paragraph') {
            const el = $('#sf-cat-drawer-snippet');
            if (el) {
                el.value = value;
            }
        }
    }

""",
)

chunk = chunk.replace(
    """    function applyScalarDisplay(el, field, rawValue) {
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

""",
    """    function applyScalarDisplay(el, field, rawValue) {
        el.dataset.sfValue = rawValue ?? '';
        if (field === 'name') {
            const text = rawValue || '';
            el.textContent = text;
            document.querySelectorAll('[data-sf-edit="name"]').forEach((node) => {
                if (node !== el) {
                    node.textContent = text;
                    node.dataset.sfValue = text;
                }
            });
            syncDrawerField(field, text);
            return;
        }
        if (field === 'h1_override') {
            const text = rawValue || cfg.general?.name || '';
            document.querySelectorAll('[data-sf-edit="h1_override"]').forEach((node) => {
                node.textContent = text;
                node.dataset.sfValue = rawValue ?? '';
            });
            syncDrawerField(field, rawValue);
            return;
        }
        if (field === 'featured_snippet_paragraph') {
            el.textContent = rawValue || '';
            document.querySelectorAll('[data-sf-edit="featured_snippet_paragraph"]').forEach((node) => {
                if (node !== el) {
                    node.textContent = rawValue || '';
                    node.dataset.sfValue = rawValue ?? '';
                }
            });
            syncDrawerField(field, rawValue);
            return;
        }
        el.textContent = rawValue;
    }

""",
)

chunk = chunk.replace(
    """        if (field === 'sku' && value === '') {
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
""",
    """        const payload = {};
        if (field === 'h1_override' || field === 'featured_snippet_paragraph') {
            payload[field] = value === '' ? null : value;
        } else {
            payload[field] = value;
        }

        if (saveBtn) {
            saveBtn.disabled = true;
        }
        quickUpdate(payload)
            .then(() => {
                applyScalarDisplay(el, field, value);
                syncDrawerField(field, value);
                toast(i18n.categoryUpdated || i18n.saved || 'Saved');
                closeScalarEditPopover();
            })
            .catch((err) => setScalarFeedback(err.message || i18n.error, true))
            .finally(() => {
                if (saveBtn) {
                    saveBtn.disabled = false;
                }
            });
""",
)

# textarea for snippet in scalar popover
chunk = chunk.replace(
    """            '<div class="sf-field"><input type="text" id="sf-scalar-edit-input" class="sf-scalar-edit-input"></div>' +""",
    """            '<div class="sf-field" id="sf-scalar-edit-field-wrap"><input type="text" id="sf-scalar-edit-input" class="sf-scalar-edit-input"></div>' +""",
)

chunk = chunk.replace(
    """        if (input) {
            input.type = type === 'number' ? 'number' : 'text';
            input.step = type === 'number' ? '0.01' : '';
            input.value = el.dataset.sfValue ?? el.textContent.trim();
            if (field === 'sku' && input.value === '—') {
                input.value = '';
            }
        }""",
    """        const wrap = $('#sf-scalar-edit-field-wrap');
        if (wrap) {
            let input = $('#sf-scalar-edit-input');
            if (field === 'featured_snippet_paragraph') {
                if (!input || input.tagName !== 'TEXTAREA') {
                    wrap.innerHTML = '<textarea id="sf-scalar-edit-input" class="sf-scalar-edit-input" rows="5"></textarea>';
                    input = $('#sf-scalar-edit-input');
                    input?.addEventListener('keydown', (e) => {
                        if (e.key === 'Escape') {
                            e.preventDefault();
                            closeScalarEditPopover();
                        }
                    });
                }
            } else if (!input || input.tagName !== 'INPUT') {
                wrap.innerHTML = '<input type="text" id="sf-scalar-edit-input" class="sf-scalar-edit-input">';
                input = $('#sf-scalar-edit-input');
                input?.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') {
                        e.preventDefault();
                        closeScalarEditPopover();
                    } else if (e.key === 'Enter') {
                        e.preventDefault();
                        saveScalarEdit();
                    }
                });
            }
            if (input) {
                input.value = el.dataset.sfValue ?? el.textContent.trim();
            }
        }""",
)

chunk = chunk.replace(
    "const field = zone.dataset.seoField || 'description';",
    "const field = zone.dataset.seoField || 'description_above';",
)

out = header + chunk + footer
out_path = root / "Modules/Catalog/resources/assets/js/storefront-category-inline-edit.js"
out_path.write_text(out, encoding="utf-8")
public_path = root / "public/modules/catalog/js/storefront-category-inline-edit.js"
public_path.write_text(out, encoding="utf-8")
print("Wrote", out_path, len(out))
