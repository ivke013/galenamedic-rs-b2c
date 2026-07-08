/**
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
        const match = url.match(/\/storage\/[^\s"'?#]*/);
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
        const field = zone.dataset.seoField || 'description_above';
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
            if (!block || block.closest('#sf-category-drawer') || block.closest('.note-editor') || block.closest('#sf-block-edit-popover')) {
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
        name: () => i18n.inlineEditFieldName || 'Category name',
        h1_override: () => i18n.inlineEditFieldH1 || 'Heading (H1)',
        featured_snippet_paragraph: () => i18n.inlineEditFieldSnippet || 'Featured snippet',
    };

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
            '<div class="sf-field" id="sf-scalar-edit-field-wrap"><input type="text" id="sf-scalar-edit-input" class="sf-scalar-edit-input"></div>' +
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
        const wrap = $('#sf-scalar-edit-field-wrap');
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
        }
        setScalarFeedback('');
        pop.classList.remove('hidden');
        positionScalarPopover(el);
        input?.focus();
        input?.select();
    }

    function syncDrawerField(field, value) {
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

    function applyScalarDisplay(el, field, rawValue) {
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
        const payload = {};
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
                if (!el || el.closest('#sf-category-drawer') || el.closest('.note-editor') || el.closest('.sf-editable-block')) {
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
