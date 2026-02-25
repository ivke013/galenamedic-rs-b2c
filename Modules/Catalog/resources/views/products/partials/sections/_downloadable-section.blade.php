@php
    $product = $product ?? null;
    $isEdit = $isEdit ?? false;
    $locale = app()->getLocale() ?: 'en';
    $downloadLimit = old('download_limit', $product?->download_limit ?? '');
    $expiresInDays = old('download_expires_in_days', $product?->download_expires_in_days ?? '');
    $requiresLogin = old('download_requires_login', $product?->download_requires_login ?? true);
@endphp
<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#downloadableSection" aria-expanded="false" aria-controls="downloadableSection">
            <span class="accordion-title">{{ __('catalog::catalog.downloads_section_title', [], 'Downloads / Digitalni sadržaj') }}</span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="downloadableSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div class="mb-4">
                <h6 class="mb-3">{{ __('catalog::catalog.download_rules', [], 'Pravila') }}</h6>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">{{ __('catalog::catalog.download_limit', [], 'Broj preuzimanja (limit)') }}</label>
                        <input type="number" class="form-control" name="download_limit" id="download_limit" min="0" step="1" value="{{ $downloadLimit }}" placeholder="{{ __('catalog::catalog.download_unlimited', [], 'Neograničeno') }}">
                        <small class="text-muted">{{ __('catalog::catalog.download_limit_hint', [], 'Prazno = neograničeno') }}</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('catalog::catalog.download_expires_in_days', [], 'Ističe za (dana)') }}</label>
                        <input type="number" class="form-control" name="download_expires_in_days" id="download_expires_in_days" min="0" step="1" value="{{ $expiresInDays }}" placeholder="{{ __('catalog::catalog.download_never_expires', [], 'Nikad') }}">
                        <small class="text-muted">{{ __('catalog::catalog.download_expires_hint', [], 'Prazno = ne ističe') }}</small>
                    </div>
                    <div class="col-md-4 d-flex align-items-end pb-2">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="download_requires_login" id="download_requires_login" value="1" {{ $requiresLogin ? 'checked' : '' }}>
                            <label class="form-check-label" for="download_requires_login">{{ __('catalog::catalog.download_requires_login', [], 'Zahtevana prijava') }}</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-2">
                <h6 class="mb-2">{{ __('catalog::catalog.download_links_list', [], 'Lista fajlova') }}</h6>
                @if(!$isEdit || !$product)
                    <p class="text-muted small">{{ __('catalog::catalog.download_save_product_first', [], 'Sačuvajte proizvod da biste dodali linkove za preuzimanje.') }}</p>
                @else
                    <div id="downloadable-links-container">
                        <table class="table table-bordered" id="downloadable-links-table">
                            <thead>
                                <tr>
                                    <th>{{ __('catalog::catalog.download_label', [], 'Label') }}</th>
                                    <th>{{ __('catalog::catalog.download_type', [], 'Tip') }}</th>
                                    <th>{{ __('catalog::catalog.download_source', [], 'Fajl / URL') }}</th>
                                    <th style="width:80px">{{ __('catalog::catalog.position', [], 'Redosled') }}</th>
                                    <th style="width:100px"></th>
                                </tr>
                            </thead>
                            <tbody id="downloadable-links-tbody">
                                <tr><td colspan="5" class="text-center text-muted">{{ __('catalog::catalog.loading', [], 'Učitavanje...') }}</td></tr>
                            </tbody>
                        </table>
                        <div class="border rounded p-3 bg-light mb-3" id="downloadable-add-form-wrap">
                            <h6 class="mb-2">{{ __('catalog::catalog.download_add_link', [], 'Dodaj link') }}</h6>
                            <div class="row g-2 align-items-end">
                                <div class="col-md-2">
                                    <label class="form-label small mb-0">{{ __('catalog::catalog.download_label', [], 'Label') }}</label>
                                    <input type="text" class="form-control form-control-sm" id="dl-new-label" placeholder="npr. Uputstvo.pdf">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small mb-0">{{ __('catalog::catalog.download_type', [], 'Tip') }}</label>
                                    <select class="form-select form-select-sm" id="dl-new-type">
                                        <option value="file">{{ __('catalog::catalog.download_type_file', [], 'Fajl') }}</option>
                                        <option value="url">{{ __('catalog::catalog.download_type_url', [], 'URL') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-4" id="dl-new-file-wrap">
                                    <label class="form-label small mb-0">{{ __('catalog::catalog.download_file', [], 'Fajl') }}</label>
                                    <input type="file" class="form-control form-control-sm" id="dl-new-file" accept=".pdf,.doc,.docx,.zip,.xls,.xlsx">
                                </div>
                                <div class="col-md-4 d-none" id="dl-new-url-wrap">
                                    <label class="form-label small mb-0">URL</label>
                                    <input type="url" class="form-control form-control-sm" id="dl-new-url" placeholder="https://...">
                                </div>
                                <div class="col-md-2">
                                    <button type="button" class="btn btn-primary btn-sm" id="dl-add-btn">{{ __('catalog::catalog.add', [], 'Dodaj') }}</button>
                                </div>
                            </div>
                            <div id="dl-add-error" class="text-danger small mt-1 d-none"></div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@if($isEdit && $product)
@push('scripts')
<script>
(function() {
    var productId = {{ $product->id }};
    var baseUrl = '{{ url("admin/catalog/products") }}';
    var csrf = '{{ csrf_token() }}';

    function dlLinksUrl() { return baseUrl + '/' + productId + '/downloadable-links'; }
    function dlLinkUrl(id) { return baseUrl + '/' + productId + '/downloadable-links/' + id; }

    function loadLinks() {
        fetch(dlLinksUrl(), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var tbody = document.getElementById('downloadable-links-tbody');
                if (!tbody) return;
                if (!data.success || !data.links || data.links.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-muted">' + (data.links && data.links.length === 0 ? '{{ __("catalog::catalog.download_no_links", [], "Nema linkova. Dodajte preko forme ispod.") }}' : '') + '</td></tr>';
                    return;
                }
                tbody.innerHTML = data.links.map(function(link) {
                    var typeLabel = link.link_type === 'url' ? 'URL' : 'Fajl';
                    var src = link.link_type === 'url' ? (link.file_path || '') : (link.file_path ? link.file_path.split('/').pop() : '');
                    return '<tr data-id="' + link.id + '">' +
                        '<td>' + (link.label || '') + '</td>' +
                        '<td>' + typeLabel + '</td>' +
                        '<td class="small">' + (src || '-') + '</td>' +
                        '<td>' + (link.position ?? 0) + '</td>' +
                        '<td><button type="button" class="btn btn-sm btn-danger dl-delete-btn" data-id="' + link.id + '">{{ __("catalog::catalog.delete", [], "Obriši") }}</button></td>' +
                        '</tr>';
                }).join('');
                bindDeleteButtons();
            })
            .catch(function() {
                var tbody = document.getElementById('downloadable-links-tbody');
                if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="text-danger">Greška učitavanja.</td></tr>';
            });
    }

    function bindDeleteButtons() {
        document.querySelectorAll('.dl-delete-btn').forEach(function(btn) {
            btn.onclick = function() {
                if (!confirm('{{ __("catalog::catalog.download_confirm_delete", [], "Obrisati ovaj link?") }}')) return;
                var id = btn.getAttribute('data-id');
                fetch(dlLinkUrl(id), { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                    .then(function(r) { return r.json(); })
                    .then(function(data) { if (data.success) loadLinks(); });
            };
        });
    }

    document.getElementById('dl-new-type').addEventListener('change', function() {
        var isUrl = this.value === 'url';
        document.getElementById('dl-new-file-wrap').classList.toggle('d-none', isUrl);
        document.getElementById('dl-new-url-wrap').classList.toggle('d-none', !isUrl);
    });

    document.getElementById('dl-add-btn').addEventListener('click', function() {
        var label = document.getElementById('dl-new-label').value.trim();
        var type = document.getElementById('dl-new-type').value;
        var errEl = document.getElementById('dl-add-error');
        errEl.classList.add('d-none');
        if (!label) { errEl.textContent = '{{ __("catalog::catalog.download_label_required", [], "Label je obavezan.") }}'; errEl.classList.remove('d-none'); return; }
        var formData = new FormData();
        formData.append('_token', csrf);
        formData.append('link_type', type);
        formData.append('label', label);
        if (type === 'file') {
            var file = document.getElementById('dl-new-file').files[0];
            if (!file) { errEl.textContent = '{{ __("catalog::catalog.download_file_required", [], "Izaberite fajl.") }}'; errEl.classList.remove('d-none'); return; }
            formData.append('file', file);
        } else {
            var url = document.getElementById('dl-new-url').value.trim();
            if (!url) { errEl.textContent = 'URL je obavezan.'; errEl.classList.remove('d-none'); return; }
            formData.append('url', url);
        }
        this.disabled = true;
        fetch(dlLinksUrl(), { method: 'POST', body: formData, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                document.getElementById('dl-add-btn').disabled = false;
                if (data.success) {
                    document.getElementById('dl-new-label').value = '';
                    document.getElementById('dl-new-file').value = '';
                    document.getElementById('dl-new-url').value = '';
                    loadLinks();
                } else {
                    errEl.textContent = data.message || 'Greška'; errEl.classList.remove('d-none');
                }
            })
            .catch(function() { document.getElementById('dl-add-btn').disabled = false; errEl.textContent = 'Greška mreže.'; errEl.classList.remove('d-none'); });
    });

    if (document.getElementById('downloadable-links-tbody')) loadLinks();
})();
</script>
@endpush
@endif
