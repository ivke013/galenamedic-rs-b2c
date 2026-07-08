
<div class="modal fade" id="duplicates-modal" tabindex="-1" aria-labelledby="duplicates-modal-label" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable duplicates-modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="duplicates-modal-label">Provera duplikata (po nazivu)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <p class="text-muted small mb-0 px-3 pt-3">Grupe proizvoda: isti normalizovani naziv ili jedan sadrži drugi ili fuzzy sličnost ≥85%. Samo grupe sa različitim dobavljačima.</p>
                <div id="duplicates-toolbar" class="d-none px-3 py-2 border-bottom bg-white">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <label class="mb-0 me-1"><input type="checkbox" id="duplicates-filter-suppliers" class="form-check-input me-1"> Samo različiti dobavljači</label>
                        <select id="duplicates-sort" class="form-select form-select-sm" style="width: auto;">
                            <option value="count_desc">Broj proizvoda (opadajuće)</option>
                            <option value="name">Naziv (A–Z)</option>
                        </select>
                        <a id="duplicates-export-btn" href="#" class="btn btn-sm btn-outline-secondary">Izvezi CSV</a>
                        <span id="duplicates-meta" class="ms-auto text-muted small"></span>
                    </div>
                </div>
                <div id="duplicates-loading" class="text-center py-5 d-none">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 mb-0">Učitavanje…</p>
                </div>
                <div id="duplicates-empty" class="text-center py-5 text-muted d-none">
                    Nema grupa sa istim nazivom.
                </div>
                <div id="duplicates-table-wrap" class="d-none p-3">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0 duplicates-groups-table">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 2.5rem;">#</th>
                                    <th style="min-width: 12rem;">Naziv (normalizovan)</th>
                                    <th style="width: 4rem;">Broj</th>
                                    <th style="width: 5rem;">Sličnost</th>
                                    <th>Proizvodi u grupi</th>
                                    <th style="width: 6rem;">Akcija</th>
                                </tr>
                            </thead>
                            <tbody id="duplicates-tbody"></tbody>
                        </table>
                    </div>
                </div>
                <div id="duplicates-pagination" class="d-none px-3 py-2 border-top bg-white d-flex justify-content-between align-items-center">
                    <button type="button" id="duplicates-prev" class="btn btn-sm btn-outline-secondary">← Prethodna</button>
                    <span id="duplicates-page-info" class="text-muted small"></span>
                    <button type="button" id="duplicates-next" class="btn btn-sm btn-outline-secondary">Sledeća →</button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zatvori</button>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/duplicates-modal.blade.php ENDPATH**/ ?>