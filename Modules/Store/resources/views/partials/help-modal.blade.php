<div class="modal fade" id="store_help_modal" tabindex="-1" aria-labelledby="store_help_modal_label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mw-700px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fw-bold" id="store_help_modal_label">
                    <i class="ki-duotone ki-information-5 fs-2 me-2 text-primary">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    {{ __('store::store.help.title') }}
                </h2>
                <div class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal" aria-label="{{ __('store::store.help.button') }}">
                    <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                </div>
            </div>
            <div class="modal-body py-5 px-7">
                <div class="accordion accordion-icon-collapse" id="store_help_accordion">
                    <div class="accordion-item mb-5 mb-md-10">
                        <h3 class="accordion-header">
                            <button class="accordion-button fs-4 fw-bold collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help_store_intro" aria-expanded="false" aria-controls="help_store_intro">
                                {{ __('store::store.help.intro_title') }}
                            </button>
                        </h3>
                        <div id="help_store_intro" class="accordion-collapse collapse" data-bs-parent="#store_help_accordion">
                            <div class="accordion-body fs-6 text-gray-700">
                                {!! __('store::store.help.intro_body') !!}
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item mb-5 mb-md-10">
                        <h3 class="accordion-header">
                            <button class="accordion-button fs-4 fw-bold collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help_store_usage" aria-expanded="false" aria-controls="help_store_usage">
                                {{ __('store::store.help.usage_title') }}
                            </button>
                        </h3>
                        <div id="help_store_usage" class="accordion-collapse collapse" data-bs-parent="#store_help_accordion">
                            <div class="accordion-body fs-6 text-gray-700">
                                {!! __('store::store.help.usage_body') !!}
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item mb-5 mb-md-10">
                        <h3 class="accordion-header">
                            <button class="accordion-button fs-4 fw-bold collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help_store_fields" aria-expanded="false" aria-controls="help_store_fields">
                                {{ __('store::store.help.fields_title') }}
                            </button>
                        </h3>
                        <div id="help_store_fields" class="accordion-collapse collapse" data-bs-parent="#store_help_accordion">
                            <div class="accordion-body fs-6 text-gray-700">
                                {!! __('store::store.help.fields_body') !!}
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button fs-4 fw-bold collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help_store_resolver" aria-expanded="false" aria-controls="help_store_resolver">
                                {{ __('store::store.help.resolver_title') }}
                            </button>
                        </h3>
                        <div id="help_store_resolver" class="accordion-collapse collapse" data-bs-parent="#store_help_accordion">
                            <div class="accordion-body fs-6 text-gray-700">
                                {!! __('store::store.help.resolver_body') !!}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
