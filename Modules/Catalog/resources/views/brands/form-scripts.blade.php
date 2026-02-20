{{--
  Brand Create/Edit - Form Scripts
  -------------------------------
  Summernote: Rich text editor za description (lokalno u admin temi)
  jQuery: Admin layout već uključuje jQuery - ne učitavati ponovo
--}}
@push('vendor-styles')
<link href="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.css') }}" rel="stylesheet" type="text/css" />
@endpush

@push('vendor-scripts')
<script src="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js') }}"></script>
@endpush

@include('media::partials.picker-modal')

@push('scripts')
@include('media::partials.picker-script')
{{-- Inline script: slug check, Summernote init, logo zone, AJAX submit (edit) --}}
<script>
(function() {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const formEl = document.getElementById('brand-form') || document.querySelector('form[action*="brands"]');
    const isEdit = !!formEl?.querySelector('input[name="_method"][value="PUT"]');
    const brandId = formEl?.dataset?.brandId || (isEdit ? (formEl?.action?.match(/brands\/(\d+)/)?.[1] || '') : '') || '';

    // --- Slug availability check (debounced, exclude current on edit) ---
    let slugCheckTimeout = null;
    let slugCheckAbort = null;
    let slugLastAvailable = null;

    function slugify(s) {
        if (!s) return '';
        return String(s).toLowerCase()
            .replace(/[\u0400-\u04FF]/g, function(ch) {
                var map = {'а':'a','б':'b','в':'v','г':'g','д':'d','ђ':'d','е':'e','ж':'z','з':'z','и':'i','ј':'j','к':'k','л':'l','љ':'l','м':'m','н':'n','њ':'n','о':'o','п':'p','р':'r','с':'s','т':'t','ћ':'c','у':'u','ф':'f','х':'h','ц':'c','ч':'c','џ':'d','ш':'s'};
                return map[ch] || ch;
            })
            .replace(/\s+/g, '-')
            .replace(/[^\w\-]+/g, '')
            .replace(/\-\-+/g, '-')
            .replace(/^-+|-+$/g, '') || 'brand';
    }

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
        var url = '{{ route("catalog.brands.check-slug") }}?slug=' + encodeURIComponent(slug);
        if (brandId) url += '&exclude_brand_id=' + brandId;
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
                        fb.textContent = '{{ __("catalog::catalog.slug_available") }}';
                        fb.classList.remove('d-none');
                    } else {
                        slugInp.classList.remove('is-valid');
                        slugInp.classList.add('is-invalid');
                        fb.className = 'invalid-feedback';
                        fb.textContent = '{{ __("catalog::catalog.slug_taken") }}';
                        fb.classList.remove('d-none');
                    }
                }
            })
            .catch(function(err) {
                slugCheckAbort = null;
                if (err.name !== 'AbortError') { clearSlugFeedback(); }
            });
    }

    function debouncedSlugCheck() {
        if (slugCheckTimeout) clearTimeout(slugCheckTimeout);
        slugCheckTimeout = setTimeout(checkSlugAvailability, 300);
    }

    // Name -> slug suggest (create only)
    if (!isEdit) {
        document.getElementById('brand-name-input')?.addEventListener('blur', function() {
            var slugInp = document.getElementById('brand-slug');
            if (slugInp && !slugInp.dataset.manuallyEdited) {
                var name = this.value?.trim();
                if (name) {
                    fetch('{{ route("catalog.brands.suggest-slug") }}?name=' + encodeURIComponent(name), { headers: { 'Accept': 'application/json' } })
                        .then(function(r) { return r.json(); })
                        .then(function(d) { if (d.slug) slugInp.value = d.slug; debouncedSlugCheck(); });
                }
            }
        });
    }
    document.getElementById('brand-slug')?.addEventListener('input', function() {
        this.dataset.manuallyEdited = '1';
        debouncedSlugCheck();
    });

    // --- Summernote rich text editor (description) ---
    if (typeof $ !== 'undefined' && $.fn.summernote) {
        $('#brand-description').summernote({ height: 200, toolbar: [['style',['bold','italic','underline']],['para',['ul','ol']],['insert',['link']]] });
    }

    // --- Logo zone: click to upload, remove, select from gallery ---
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
                r.onload = function() { preview.style.backgroundImage = 'url(' + r.result + ')'; };
                r.readAsDataURL(f);
                placeholder.classList.add('d-none');
                if (btnRemove) btnRemove.classList.remove('d-none');
                removeInput.value = '0';
                if (imageMediaIdInput) imageMediaIdInput.value = '';
            }
        });
    }
    if (btnRemove) {
        btnRemove.addEventListener('click', function(e) {
            e.preventDefault(); e.stopPropagation();
            preview.style.backgroundImage = '';
            placeholder.classList.remove('d-none');
            btnRemove.classList.add('d-none');
            if (input) input.value = '';
            removeInput.value = '1';
            if (imageMediaIdInput) imageMediaIdInput.value = '';
        });
    }

    // Select from Gallery
    document.getElementById('btn-brand-select-gallery')?.addEventListener('click', function(e) {
        e.preventDefault();
        if (typeof MediaPicker !== 'undefined') {
            MediaPicker.open({
                onSelect: function(selected) {
                    if (selected && selected.id) {
                        preview.style.backgroundImage = 'url(' + (selected.url || '') + ')';
                        preview.style.backgroundSize = 'cover';
                        placeholder.classList.add('d-none');
                        btnRemove.classList.remove('d-none');
                        removeInput.value = '0';
                        imageMediaIdInput.value = selected.id;
                    }
                }
            });
        }
    });

    // --- Edit: AJAX submit sa redirect potvrdom (slug promenjen) ---
    if (isEdit && brandId) {
        var form = document.querySelector('form[action*="brands"]');
        var originalSlug = document.getElementById('brand-slug')?.value?.trim() || '';

        form?.addEventListener('submit', function(e) {
            e.preventDefault();
            var slugInp = document.getElementById('brand-slug');
            var newSlug = slugInp?.value?.trim() || '';
            var slugChanged = originalSlug !== '' && newSlug !== '' && newSlug !== originalSlug;

            if (slugLastAvailable === false) {
                if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: '{{ __("catalog::catalog.slug_taken") }}' });
                else alert('{{ __("catalog::catalog.slug_taken") }}');
                return;
            }

            var doSubmit = function(createRedirect) {
                document.getElementById('brand-create-redirect').value = createRedirect ? '1' : '0';
                if (typeof $ !== 'undefined' && $('#brand-description').data('summernote')) {
                    $('#brand-description').summernote('code', $('#brand-description').summernote('code'));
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
                        var msg = '{{ __("catalog::catalog.saved") }}';
                        if (res.data.redirect_created && res.data.redirect_from && res.data.redirect_to) {
                            msg += '\n' + '{{ __("catalog::catalog.redirect_created") }}'.replace('{from}', res.data.redirect_from).replace('{to}', res.data.redirect_to);
                        } else if (slugChanged && !res.data.redirect_created) {
                            msg = '{{ __("catalog::catalog.saved_no_redirect") }}';
                        }
                        if (typeof Swal !== 'undefined') Swal.fire({ icon: 'success', title: msg, timer: 2500, showConfirmButton: false });
                        setTimeout(function() { window.location.href = '{{ route("catalog.brands.index") }}'; }, 500);
                    } else if (res.data && res.data.errors) {
                        var errMsg = Object.values(res.data.errors).flat().join(' ');
                        if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: '{{ __("catalog::catalog.save_error") }}', text: errMsg });
                        else alert(errMsg);
                    }
                }).catch(function(err) {
                    if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: '{{ __("catalog::catalog.save_error") }}' });
                    else alert('{{ __("catalog::catalog.save_error") }}');
                }).finally(function() {
                    if (btn) btn.disabled = false;
                });
            };

            if (slugChanged && typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'question',
                    title: '{{ __("catalog::catalog.redirect_confirm_title") }}',
                    html: '<p>{{ __("catalog::catalog.redirect_confirm_text") }}</p><p class="mt-3"><strong>{{ __("catalog::catalog.redirect_from") }}:</strong> /' + (originalSlug || '').replace(/</g, '&lt;') + '</p><p><strong>{{ __("catalog::catalog.redirect_to") }}:</strong> /' + (newSlug || '').replace(/</g, '&lt;') + '</p>',
                    showCancelButton: true,
                    confirmButtonText: '{{ __("catalog::catalog.redirect_yes") }}',
                    cancelButtonText: '{{ __("catalog::catalog.redirect_no") }}'
                }).then(function(result) {
                    if (result.isConfirmed) doSubmit(true);
                    else if (result.dismiss === Swal.DismissReason.cancel) doSubmit(false);
                });
                return;
            }
            if (slugChanged && typeof Swal === 'undefined') {
                if (confirm('{{ __("catalog::catalog.redirect_confirm_text") }}\n/{{ __("catalog::catalog.redirect_from") }}: ' + originalSlug + '\n/{{ __("catalog::catalog.redirect_to") }}: ' + newSlug)) {
                    doSubmit(true);
                } else {
                    doSubmit(false);
                }
                return;
            }
            doSubmit(true);
        });
    }

    // Initial slug check
    if (document.getElementById('brand-slug')?.value?.trim()) {
        debouncedSlugCheck();
    }
})();
</script>
@endpush
