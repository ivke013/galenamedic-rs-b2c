{{--
  Modal pomoći / uputstva sa accordion-om.
  Očekuje $section: 'users' | 'roles' | 'permissions'
--}}
<div class="modal fade" id="usermanager_help_modal" tabindex="-1" aria-labelledby="usermanager_help_modal_label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable mw-700px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fw-bold" id="usermanager_help_modal_label">
                    <i class="ki-duotone ki-information-5 fs-2 me-2 text-primary">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    {{ __('usermanager::usermanager.help.title') }}
                </h2>
                <div class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal" aria-label="{{ __('usermanager::usermanager.confirm_cancel') }}">
                    <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                </div>
            </div>
            <div class="modal-body py-5 px-7">
                <div class="accordion accordion-icon-collapse" id="usermanager_help_accordion">
                    @if($section === 'users')
                        {{-- Korisnici: Uputstvo --}}
                        <div class="accordion-item mb-5 mb-md-10">
                            <h3 class="accordion-header">
                                <button class="accordion-button fs-4 fw-bold collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help_users_intro" aria-expanded="false" aria-controls="help_users_intro">
                                    {{ __('usermanager::usermanager.help.users_intro_title') }}
                                </button>
                            </h3>
                            <div id="help_users_intro" class="accordion-collapse collapse" data-bs-parent="#usermanager_help_accordion">
                                <div class="accordion-body fs-6 text-gray-700">
                                    {!! __('usermanager::usermanager.help.users_intro_body') !!}
                                </div>
                            </div>
                        </div>
                        {{-- Korisnici: Legenda --}}
                        <div class="accordion-item mb-5 mb-md-10">
                            <h3 class="accordion-header">
                                <button class="accordion-button fs-4 fw-bold collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help_users_legend" aria-expanded="false" aria-controls="help_users_legend">
                                    {{ __('usermanager::usermanager.help.users_legend_title') }}
                                </button>
                            </h3>
                            <div id="help_users_legend" class="accordion-collapse collapse" data-bs-parent="#usermanager_help_accordion">
                                <div class="accordion-body fs-6 text-gray-700">
                                    {!! __('usermanager::usermanager.help.users_legend_body') !!}
                                </div>
                            </div>
                        </div>
                        {{-- Korisnici: Akcije --}}
                        <div class="accordion-item mb-5 mb-md-10">
                            <h3 class="accordion-header">
                                <button class="accordion-button fs-4 fw-bold collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help_users_actions" aria-expanded="false" aria-controls="help_users_actions">
                                    {{ __('usermanager::usermanager.help.users_actions_title') }}
                                </button>
                            </h3>
                            <div id="help_users_actions" class="accordion-collapse collapse" data-bs-parent="#usermanager_help_accordion">
                                <div class="accordion-body fs-6 text-gray-700">
                                    {!! __('usermanager::usermanager.help.users_actions_body') !!}
                                </div>
                            </div>
                        </div>
                        {{-- Korisnici: Hijerarhija --}}
                        <div class="accordion-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button fs-4 fw-bold collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help_users_hierarchy" aria-expanded="false" aria-controls="help_users_hierarchy">
                                    {{ __('usermanager::usermanager.help.users_hierarchy_title') }}
                                </button>
                            </h3>
                            <div id="help_users_hierarchy" class="accordion-collapse collapse" data-bs-parent="#usermanager_help_accordion">
                                <div class="accordion-body fs-6 text-gray-700">
                                    {!! __('usermanager::usermanager.help.users_hierarchy_body') !!}
                                </div>
                            </div>
                        </div>
                    @elseif($section === 'roles')
                        {{-- Uloge: Uputstvo --}}
                        <div class="accordion-item mb-5 mb-md-10">
                            <h3 class="accordion-header">
                                <button class="accordion-button fs-4 fw-bold collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help_roles_intro" aria-expanded="false" aria-controls="help_roles_intro">
                                    {{ __('usermanager::usermanager.help.roles_intro_title') }}
                                </button>
                            </h3>
                            <div id="help_roles_intro" class="accordion-collapse collapse" data-bs-parent="#usermanager_help_accordion">
                                <div class="accordion-body fs-6 text-gray-700">
                                    {!! __('usermanager::usermanager.help.roles_intro_body') !!}
                                </div>
                            </div>
                        </div>
                        {{-- Uloge: Legenda --}}
                        <div class="accordion-item mb-5 mb-md-10">
                            <h3 class="accordion-header">
                                <button class="accordion-button fs-4 fw-bold collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help_roles_legend" aria-expanded="false" aria-controls="help_roles_legend">
                                    {{ __('usermanager::usermanager.help.roles_legend_title') }}
                                </button>
                            </h3>
                            <div id="help_roles_legend" class="accordion-collapse collapse" data-bs-parent="#usermanager_help_accordion">
                                <div class="accordion-body fs-6 text-gray-700">
                                    {!! __('usermanager::usermanager.help.roles_legend_body') !!}
                                </div>
                            </div>
                        </div>
                        {{-- Uloge: Hijerarhija --}}
                        <div class="accordion-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button fs-4 fw-bold collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help_roles_hierarchy" aria-expanded="false" aria-controls="help_roles_hierarchy">
                                    {{ __('usermanager::usermanager.help.roles_hierarchy_title') }}
                                </button>
                            </h3>
                            <div id="help_roles_hierarchy" class="accordion-collapse collapse" data-bs-parent="#usermanager_help_accordion">
                                <div class="accordion-body fs-6 text-gray-700">
                                    {!! __('usermanager::usermanager.help.roles_hierarchy_body') !!}
                                </div>
                            </div>
                        </div>
                    @else
                        {{-- Dozvole: Uputstvo --}}
                        <div class="accordion-item mb-5 mb-md-10">
                            <h3 class="accordion-header">
                                <button class="accordion-button fs-4 fw-bold collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help_permissions_intro" aria-expanded="false" aria-controls="help_permissions_intro">
                                    {{ __('usermanager::usermanager.help.permissions_intro_title') }}
                                </button>
                            </h3>
                            <div id="help_permissions_intro" class="accordion-collapse collapse" data-bs-parent="#usermanager_help_accordion">
                                <div class="accordion-body fs-6 text-gray-700">
                                    {!! __('usermanager::usermanager.help.permissions_intro_body') !!}
                                </div>
                            </div>
                        </div>
                        {{-- Dozvole: Legenda / format --}}
                        <div class="accordion-item mb-5 mb-md-10">
                            <h3 class="accordion-header">
                                <button class="accordion-button fs-4 fw-bold collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help_permissions_legend" aria-expanded="false" aria-controls="help_permissions_legend">
                                    {{ __('usermanager::usermanager.help.permissions_legend_title') }}
                                </button>
                            </h3>
                            <div id="help_permissions_legend" class="accordion-collapse collapse" data-bs-parent="#usermanager_help_accordion">
                                <div class="accordion-body fs-6 text-gray-700">
                                    {!! __('usermanager::usermanager.help.permissions_legend_body') !!}
                                </div>
                            </div>
                        </div>
                        {{-- Dozvole: Grupe --}}
                        <div class="accordion-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button fs-4 fw-bold collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help_permissions_groups" aria-expanded="false" aria-controls="help_permissions_groups">
                                    {{ __('usermanager::usermanager.help.permissions_groups_title') }}
                                </button>
                            </h3>
                            <div id="help_permissions_groups" class="accordion-collapse collapse" data-bs-parent="#usermanager_help_accordion">
                                <div class="accordion-body fs-6 text-gray-700">
                                    {!! __('usermanager::usermanager.help.permissions_groups_body') !!}
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
