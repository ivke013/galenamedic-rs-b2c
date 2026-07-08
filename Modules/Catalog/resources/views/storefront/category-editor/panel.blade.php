@php
    $ec = $categoryEditor->toArray();
    $g = $ec['general'];
    $c = $ec['content'];
    $seo = $ec['seo'];
@endphp

<div id="sf-category-drawer-overlay" aria-hidden="true" data-open="false"></div>

<div id="sf-category-drawer" class="translate-x-full" aria-hidden="true">
    <div class="sf-drawer-header">
        <h3>{{ __('catalog::catalog.edit_category') }}</h3>
        <button type="button" id="sf-category-drawer-close" aria-label="Close">
            <svg class="sf-drawer-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <a href="{{ $ec['urls']['adminEdit'] }}" target="_blank" rel="noopener" class="sf-drawer-admin-link">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
        {{ __('catalog::catalog.edit_in_admin') }}
    </a>

    <div class="sf-drawer-tabs" role="tablist">
        <button type="button" class="sf-drawer-tab" data-tab="general">{{ __('catalog::catalog.tab_general') }}</button>
        <button type="button" class="sf-drawer-tab" data-tab="content">{{ __('catalog::catalog.tab_content') }}</button>
        <button type="button" class="sf-drawer-tab" data-tab="seo">{{ __('catalog::catalog.tab_seo') }}</button>
    </div>

    <div class="sf-drawer-body">
        <div id="sf-tab-general" class="sf-tab-pane hidden">
            <div class="sf-field">
                <label class="sf-field-label" for="sf-cat-drawer-name">{{ __('catalog::catalog.field_name') }}</label>
                <input type="text" id="sf-cat-drawer-name" value="{{ e($g['name']) }}">
            </div>
            <div class="sf-field">
                <label class="sf-field-label" for="sf-cat-drawer-slug">{{ __('catalog::catalog.slug') }}</label>
                <input type="text" id="sf-cat-drawer-slug" value="{{ e($g['slug']) }}" autocomplete="off">
                <p id="sf-cat-drawer-slug-feedback" class="sf-slug-feedback" hidden></p>
            </div>
            <div class="sf-field sf-field--row">
                <label class="sf-field-label">
                    <input type="checkbox" id="sf-cat-drawer-enabled" @checked($g['enabled'])>
                    {{ __('catalog::catalog.enabled') }}
                </label>
            </div>
            <div class="sf-field sf-field--row">
                <label class="sf-field-label">
                    <input type="checkbox" id="sf-cat-drawer-include-menu" @checked($g['include_in_menu'])>
                    {{ __('catalog::catalog.include_in_menu') }}
                </label>
            </div>
            <button type="button" id="sf-cat-drawer-save-general" class="sf-drawer-btn-primary">{{ __('catalog::catalog.save') }}</button>
        </div>

        <div id="sf-tab-content" class="sf-tab-pane hidden">
            <div class="sf-field">
                <label class="sf-field-label" for="sf-cat-drawer-h1">{{ __('catalog::catalog.h1_override') }}</label>
                <input type="text" id="sf-cat-drawer-h1" value="{{ e($c['h1_override']) }}" maxlength="255">
            </div>
            <div class="sf-field">
                <label class="sf-field-label" for="sf-cat-drawer-snippet">{{ __('catalog::catalog.featured_snippet_paragraph') }}</label>
                <textarea id="sf-cat-drawer-snippet" rows="3" maxlength="2000">{{ e($c['featured_snippet_paragraph']) }}</textarea>
            </div>
            <div class="sf-field">
                <label class="sf-field-label">{{ __('catalog::catalog.description_above') }}</label>
                <textarea id="sf-cat-drawer-desc-above" class="sf-summernote-field" rows="8"></textarea>
            </div>
            <div class="sf-field">
                <label class="sf-field-label">{{ __('catalog::catalog.description_below') }}</label>
                <textarea id="sf-cat-drawer-desc-below" class="sf-summernote-field" rows="8"></textarea>
            </div>
            <button type="button" id="sf-cat-drawer-save-content" class="sf-drawer-btn-primary">{{ __('catalog::catalog.save') }}</button>
        </div>

        <div id="sf-tab-seo" class="sf-tab-pane hidden">
            <div class="sf-field">
                <div class="sf-field-row">
                    <label class="sf-field-label" for="sf-cat-drawer-meta-title">{{ __('catalog::catalog.meta_title') }}</label>
                    <span id="sf-cat-meta-title-count">0 / 60</span>
                </div>
                <input type="text" id="sf-cat-drawer-meta-title" value="{{ e($seo['meta_title']) }}" maxlength="255">
            </div>
            <div class="sf-field">
                <div class="sf-field-row">
                    <label class="sf-field-label" for="sf-cat-drawer-meta-description">{{ __('catalog::catalog.meta_description') }}</label>
                    <span id="sf-cat-meta-desc-count">0 / 160</span>
                </div>
                <textarea id="sf-cat-drawer-meta-description" rows="3" maxlength="500">{{ e($seo['meta_description']) }}</textarea>
            </div>
            <div class="sf-field">
                <label class="sf-field-label" for="sf-cat-drawer-meta-robots">{{ __('catalog::catalog.meta_robots') }}</label>
                <input type="text" id="sf-cat-drawer-meta-robots" value="{{ e($seo['meta_robots']) }}" maxlength="100">
            </div>
            <button type="button" id="sf-cat-drawer-save-seo" class="sf-drawer-btn-primary">{{ __('catalog::catalog.save_seo') }}</button>
        </div>
    </div>
</div>
