{{-- Customer form styles – aligned with product form / admin-crud --}}
@push('styles')
<style>
#kt_wrapper, #kt_content, #kt_post, #kt_content_container { overflow-x: visible !important; }

.page-main-actions {
    background: #f8f8f8;
    border-bottom: 1px solid #e3e3e3;
    border-top: 1px solid #e3e3e3;
    padding: 1.5rem;
    margin: 0 0 1rem 0;
    position: relative;
    z-index: 100;
}
.page-actions { display: flex; justify-content: flex-end; align-items: center; gap: 1rem; }
.page-actions-buttons { display: flex; gap: 0.8rem; align-items: center; }

fieldset { border: none; padding: 0; margin: 0; }

/* Select2 full width – match text inputs */
#customer-form .select2-container { width: 100% !important; display: block !important; }
#customer-form .select2-container .select2-selection { width: 100% !important; box-sizing: border-box !important; }
#customer-form select[data-control="select2"] { width: 100% !important; }

.form-group { margin-bottom: 1.5rem; }
.form-group label {
    font-size: 1.1rem;
    font-weight: 700 !important;
    line-height: 3.2rem;
    padding: 0;
    white-space: nowrap;
    color: #000;
    margin: 0;
    text-align: right;
}
.form-group label .required { color: red; }

.action-back {
    background: none !important; border: none !important; color: #514943 !important;
    padding: 0.5rem 0 !important; font-size: 1.1rem !important; cursor: pointer;
    text-decoration: none; display: inline-flex !important; align-items: center; gap: 0.4rem;
}
.action-back::before { content: '←'; font-size: 1.2rem; }
.action-back:hover { color: #eb5202 !important; }

.action-default.primary, button.primary {
    background-color: #eb5202 !important; border-color: #eb5202 !important; color: #fff !important;
    padding: .6rem 1em !important; border-radius: 0 !important; font-weight: 600 !important;
    cursor: pointer; text-decoration: none; display: inline-flex; align-items: center;
}
.action-default.primary:hover, button.primary:hover { background-color: #d04a02 !important; }

.action-secondary {
    background-color: #514943 !important; border: none !important; color: #fff !important;
    padding: .6rem 1em !important; border-radius: 0 !important; font-weight: 600 !important; cursor: pointer;
}
.action-secondary:hover { background-color: #3d3d3d !important; color: #fff !important; }

.actions-split { position: relative; display: inline-flex; align-items: stretch; overflow: visible; z-index: 999; }
.action-toggle {
    background: #eb5202; border: 1px solid #eb5202; color: #fff;
    padding: .6rem 1em; border-left: 1px solid rgba(255,255,255,0.2);
    border-radius: 0; cursor: pointer; min-width: 2.5rem; display: inline-flex; align-items: center; justify-content: center;
}
.action-toggle::after { content: '▼'; font-size: 0.8rem; }
.actions-split.show .action-toggle::after { transform: rotate(180deg); }
.dropdown-menu {
    position: absolute; top: 100%; right: 0; left: auto; z-index: 1000; display: none;
    min-width: 20rem; padding: 0.5rem 0; margin: 0.2rem 0 0;
    background: #fff; border: 1px solid #adadad; border-radius: 0.3rem; box-shadow: 0 3px 3px rgba(0,0,0,0.15);
}
.actions-split:hover .dropdown-menu, .actions-split.show .dropdown-menu { display: block !important; }
.dropdown-menu li { list-style: none; }
.dropdown-menu .item { display: block; padding: 0.6rem 1.2rem; color: #303030; cursor: pointer; }
.dropdown-menu .item:hover { background: #e8f4f8; }

/* Accordion – same as product */
.customer-accordion { width: 100%; background: #fff; }
.customer-accordion .accordion { border: none; }
.customer-accordion .accordion-item { border: none; border-bottom: 1px solid #e3e3e3; background: #fff; }
.customer-accordion .accordion-item:last-child { border-bottom: none; }
.customer-accordion .accordion-header { margin: 0; }
.customer-accordion .accordion-button::after { display: none; }
.customer-accordion .accordion-button {
    background: #fff; border: none; padding: 1rem 1.5rem; font-size: 1.4rem; font-weight: 400;
    color: #303030; box-shadow: none; display: flex; align-items: center; justify-content: space-between;
    width: 100%; text-align: left; position: relative;
}
.customer-accordion .accordion-button:not(.collapsed) { background: #fff; color: #303030; box-shadow: none; }
.customer-accordion .accordion-button:focus { box-shadow: none; border: none; outline: none; }
.customer-accordion .accordion-title { flex: 1; font-size: 1.4rem; font-weight: 400; color: #303030; }
.customer-accordion .accordion-icon {
    width: 2.4rem; height: 2.4rem; border-radius: 50%; background: #f5f5f5;
    display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: transform 0.3s ease;
}
.customer-accordion .accordion-button:not(.collapsed) .accordion-icon { transform: rotate(180deg); }
.customer-accordion .accordion-collapse { border: none; }
.customer-accordion .accordion-body { padding: 0; background: #fff; }
.customer-accordion .accordion-body .container { padding: 2rem 1.5rem; }
</style>
@endpush

{{-- #region agent log --}}
@push('scripts')
<script>
(function(){
    function logDebug(payload) {
        fetch('http://127.0.0.1:7242/ingest/a0a04519-be5d-4f2b-a2c6-65edaa3df7ed', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Debug-Session-Id': '952d53' },
            body: JSON.stringify(Object.assign({ sessionId: '952d53', timestamp: Date.now(), location: 'customer-form-select2-width', message: 'Select2 width debug' }, payload))
        }).catch(function(){});
    }
    function run() {
        var textInput = document.querySelector('#customer-form #phone, #customer-form #state');
        var selects = document.querySelectorAll('#customer-form select[data-control="select2"]');
        var containers = document.querySelectorAll('#customer-form .select2-container');
        var col6 = document.querySelector('#customer-form .col-6');
        var data = {
            hypothesisId: 'H1',
            textInputWidth: textInput ? textInput.offsetWidth : null,
            col6Width: col6 ? col6.offsetWidth : null,
            select2Containers: [],
            selectOrigWidths: [],
            selectInlineStyle: []
        };
        containers.forEach(function(c, i) {
            data.select2Containers.push({ idx: i, offsetWidth: c.offsetWidth, style: c.getAttribute('style') || '' });
        });
        selects.forEach(function(s, i) {
            data.selectOrigWidths.push({ idx: i, id: s.id, offsetWidth: s.offsetWidth });
            data.selectInlineStyle.push({ idx: i, style: s.getAttribute('style') || '' });
        });
        logDebug({ data: data, hypothesisId: 'H1-H5' });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() { setTimeout(run, 500); });
    } else {
        setTimeout(run, 500);
    }
})();
</script>
@endpush
{{-- #endregion agent log --}}
