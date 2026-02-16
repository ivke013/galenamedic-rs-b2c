					<div id="kt_header" style="" class="header align-items-stretch">
						<!--begin::Brand-->
						<div class="header-brand" style="display: flex !important; align-items: center !important; height: 100% !important;">
							<!--begin::Logo-->
							<a href="{{ route('dashboard') }}" style="display: flex !important; align-items: center !important; height: 100% !important;">
								<img alt="Logo" src="{{ asset('admin-default/assets/media/logos/logo.png') }}" style="max-height: 120px !important; height: auto !important; width: auto !important; max-width: 350px !important; object-fit: contain !important; display: block !important;" />
							</a>
							<!--end::Logo-->
							<!--begin::Aside minimize-->
							<div id="kt_aside_toggle" class="btn btn-icon w-auto px-0 btn-active-color-primary aside-minimize" data-kt-toggle="true" data-kt-toggle-state="active" data-kt-toggle-target="body" data-kt-toggle-name="aside-minimize">
								<i class="ki-duotone ki-entrance-right fs-1 me-n1 minimize-default">
									<span class="path1"></span>
									<span class="path2"></span>
								</i>
								<i class="ki-duotone ki-entrance-left fs-1 minimize-active">
									<span class="path1"></span>
									<span class="path2"></span>
								</i>
							</div>
							<!--end::Aside minimize-->
							<!--begin::Aside toggle-->
							<div class="d-flex align-items-center d-lg-none me-n2" title="Show aside menu">
								<div class="btn btn-icon btn-active-color-primary w-30px h-30px" id="kt_aside_mobile_toggle">
									<i class="ki-duotone ki-abstract-14 fs-1">
										<span class="path1"></span>
										<span class="path2"></span>
									</i>
								</div>
							</div>
							<!--end::Aside toggle-->
						</div>
						<!--end::Brand-->
						<!--begin::Toolbar-->
						<div class="toolbar d-flex align-items-stretch">
							<!--begin::Toolbar container-->
							<div class="container-fluid py-6 py-lg-0 d-flex flex-column flex-lg-row align-items-center">
								<!--begin::Page title + breadcrumb (leva strana)-->
								@hasSection('toolbar')
								<div class="page-title d-flex justify-content-center flex-column me-5 flex-shrink-0">
									@yield('toolbar')
								</div>
								@else
								<div class="page-title d-flex justify-content-center flex-column me-5 flex-shrink-0">
									<h1 class="d-flex flex-column text-dark fw-bold fs-3 mb-0">{{ $pageTitle ?? __('admin.dashboard') }}</h1>
									<ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 pt-1">
										<li class="breadcrumb-item text-muted">
											<a href="{{ route('dashboard') }}" class="text-muted text-hover-primary">{{ __('admin.dashboard') }}</a>
										</li>
									</ul>
								</div>
								@endif
								<!--end::Page title + breadcrumb-->
								<!--begin::Search (centar)-->
								<div class="d-flex align-items-center justify-content-center flex-grow-1 px-3">
									<div class="d-flex align-items-center w-200px w-lg-250px position-relative" id="kt_global_search_wrapper">
										<div class="w-100 position-relative">
											<i class="ki-duotone ki-magnifier fs-2 position-absolute top-50 translate-middle-y ms-3 text-gray-500 z-index-1">
												<span class="path1"></span>
												<span class="path2"></span>
											</i>
											<input type="text" class="form-control form-control-solid form-control-sm ps-10 pe-10 h-40px" id="kt_global_search_input" name="q" value="{{ request('q') }}" placeholder="{{ __('admin.search_placeholder') }}" maxlength="100" autocomplete="off" />
											<span class="position-absolute top-50 end-0 translate-middle-y me-2 d-none" id="kt_global_search_spinner">
												<span class="spinner-border spinner-border-sm text-gray-500"></span>
											</span>
										</div>
										<div id="kt_global_search_dropdown" class="dropdown-menu w-100 min-w-300px p-0 mt-2 d-none shadow show" style="position: absolute; left: 0; top: 100%; z-index: 1050;">
											<div id="kt_global_search_results" style="max-height: 320px; overflow-y: auto;"></div>
											<div id="kt_global_search_empty" class="text-muted px-4 py-3 fs-7 d-none">{{ __('admin.search_no_results') }}</div>
										</div>
									</div>
								</div>
								<!--end::Search-->
								<!--begin::Action group (desna strana) - theme, language, itd. -->
								<div class="d-flex align-items-center gap-2 gap-lg-3 pe-0 flex-shrink-0">
									<!--begin::Theme mode (sakriveno u view-only modu profila drugog korisnika)-->
									@unless(!empty($viewUserMode ?? false))
									<div class="d-flex align-items-center">
										<!--begin::Menu toggle-->
										<a href="#" class="btn btn-icon btn-custom btn-icon-muted btn-active-light btn-active-color-primary w-30px h-30px w-md-40px h-md-40px" data-kt-menu-trigger="{default:'click', lg: 'hover'}" data-kt-menu-attach="parent" data-kt-menu-placement="bottom-end">
											<i class="ki-duotone ki-night-day theme-light-show fs-2 fs-md-1">
												<span class="path1"></span>
												<span class="path2"></span>
												<span class="path3"></span>
												<span class="path4"></span>
												<span class="path5"></span>
												<span class="path6"></span>
												<span class="path7"></span>
												<span class="path8"></span>
												<span class="path9"></span>
												<span class="path10"></span>
											</i>
											<i class="ki-duotone ki-moon theme-dark-show fs-2 fs-md-1">
												<span class="path1"></span>
												<span class="path2"></span>
											</i>
										</a>
										<!--begin::Menu toggle-->
										<!--begin::Menu-->
										<div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-title-gray-700 menu-icon-gray-500 menu-active-bg menu-state-color fw-semibold py-4 fs-base w-150px" data-kt-menu="true" data-kt-element="theme-mode-menu">
											<!--begin::Menu item-->
											<div class="menu-item px-3 my-0">
												<a href="#" class="menu-link px-3 py-2" data-kt-element="mode" data-kt-value="light">
													<span class="menu-icon" data-kt-element="icon">
														<i class="ki-duotone ki-night-day fs-2">
															<span class="path1"></span>
															<span class="path2"></span>
															<span class="path3"></span>
															<span class="path4"></span>
															<span class="path5"></span>
															<span class="path6"></span>
															<span class="path7"></span>
															<span class="path8"></span>
															<span class="path9"></span>
															<span class="path10"></span>
														</i>
													</span>
													<span class="menu-title">Light</span>
												</a>
											</div>
											<!--end::Menu item-->
											<!--begin::Menu item-->
											<div class="menu-item px-3 my-0">
												<a href="#" class="menu-link px-3 py-2" data-kt-element="mode" data-kt-value="dark">
													<span class="menu-icon" data-kt-element="icon">
														<i class="ki-duotone ki-moon fs-2">
															<span class="path1"></span>
															<span class="path2"></span>
														</i>
													</span>
													<span class="menu-title">Dark</span>
												</a>
											</div>
											<!--end::Menu item-->
											<!--begin::Menu item-->
											<div class="menu-item px-3 my-0">
												<a href="#" class="menu-link px-3 py-2" data-kt-element="mode" data-kt-value="system">
													<span class="menu-icon" data-kt-element="icon">
														<i class="ki-duotone ki-screen fs-2">
															<span class="path1"></span>
															<span class="path2"></span>
															<span class="path3"></span>
															<span class="path4"></span>
														</i>
													</span>
													<span class="menu-title">System</span>
												</a>
											</div>
											<!--end::Menu item-->
										</div>
										<!--end::Menu-->
									</div>
									@endunless
									<!--end::Theme mode-->
									<!--begin::Language-->
									@php
										$localeService = app(\App\Services\Localization\LocaleService::class);
										$enabledLanguages = $localeService->getAdminEnabledLanguages();
										$currentLanguage = app()->getLocale();
										$languages = [
											'en' => ['name' => 'English', 'flag' => 'united-states.svg'],
											'sr' => ['name' => 'Srpski', 'flag' => 'serbia.svg'],
										];
									@endphp
									<div class="d-flex align-items-center">
										<!--begin::Menu toggle-->
										<a href="#" class="btn btn-icon btn-custom btn-icon-muted btn-active-light btn-active-color-primary w-30px h-30px w-md-40px h-md-40px" data-kt-menu-trigger="{default:'click', lg: 'hover'}" data-kt-menu-attach="parent" data-kt-menu-placement="bottom-end">
											@if(isset($languages[$currentLanguage]))
												<img class="w-20px h-20px rounded-1" src="{{ asset('admin-default/assets/media/flags/' . $languages[$currentLanguage]['flag']) }}" alt="{{ $languages[$currentLanguage]['name'] }}">
											@else
												<i class="ki-duotone ki-abstract-26 fs-2 fs-md-1">
													<span class="path1"></span>
													<span class="path2"></span>
												</i>
											@endif
										</a>
										<!--begin::Menu toggle-->
										<!--begin::Menu-->
										<div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-title-gray-700 menu-icon-gray-500 menu-active-bg menu-state-color fw-semibold py-4 fs-base w-175px" data-kt-menu="true">
											@foreach($enabledLanguages as $lang)
												@if(isset($languages[$lang]))
													<!--begin::Menu item-->
													<div class="menu-item px-3 my-0">
														<a href="{{ route('admin.language.switch', $lang) }}" class="menu-link px-3 py-2 {{ $currentLanguage === $lang ? 'active' : '' }}">
															<span class="symbol symbol-20px me-4">
																<img class="rounded-1" src="{{ asset('admin-default/assets/media/flags/' . $languages[$lang]['flag']) }}" alt="{{ $languages[$lang]['name'] }}">
															</span>
															<span class="menu-title">{{ $languages[$lang]['name'] }}</span>
														</a>
													</div>
													<!--end::Menu item-->
												@endif
											@endforeach
										</div>
										<!--end::Menu-->
									</div>
									<!--end::Language-->
									<!--begin::Activity Logs dropdown-->
									<div class="d-flex align-items-center">
										<div class="dropdown">
											<a href="#" class="btn btn-icon btn-custom btn-icon-muted btn-active-light btn-active-color-primary w-30px h-30px w-md-40px h-md-40px" data-kt-menu-trigger="{default:'click', lg: 'hover'}" data-kt-menu-attach="parent" data-kt-menu-placement="bottom-end" id="kt_activities_dropdown_toggle">
												<i class="ki-duotone ki-abstract-26 fs-2 fs-md-1">
													<span class="path1"></span>
													<span class="path2"></span>
												</i>
												@if(isset($unread_count) && $unread_count > 0)
													<span class="position-absolute top-0 start-100 translate-middle badge badge-circle badge-danger badge-sm" id="kt_activities_badge">{{ $unread_count > 9 ? '9+' : $unread_count }}</span>
												@endif
											</a>
											<div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-title-gray-700 menu-icon-gray-500 menu-active-bg menu-state-color fw-semibold py-4 fs-base w-350px" data-kt-menu="true">
												<div class="menu-item px-3">
													<div class="menu-content d-flex align-items-center px-3">
														<h4 class="fw-bold mb-0 fs-6">Activity Log</h4>
													</div>
												</div>
												<div class="separator my-2"></div>
												@if(isset($activities) && $activities->count() > 0)
													@foreach($activities->take(5) as $act)
													@php
														$desc = strtolower($act->description);
														$actIcon = 'ki-abstract-26';
														$actClass = 'text-gray-500';
														if (stripos($desc, 'failed') !== false) { $actIcon = 'ki-information-5'; $actClass = 'text-danger'; }
														elseif (stripos($desc, 'registered') !== false) { $actIcon = 'ki-user-tick'; $actClass = 'text-info'; }
														elseif (stripos($desc, 'login') !== false || stripos($desc, 'logged') !== false) { $actIcon = 'ki-abstract-26'; $actClass = 'text-success'; }
													@endphp
													<div class="menu-item px-3 py-2">
														<div class="d-flex align-items-center">
															<span class="symbol symbol-25px me-3">
																<i class="ki-duotone {{ $actIcon }} fs-4 {{ $actClass }}"><span class="path1"></span><span class="path2"></span></i>
															</span>
															<div class="flex-grow-1 min-w-0">
																<span class="text-gray-800 text-hover-primary fw-semibold d-block truncate">{{ $act->description }}</span>
																<span class="text-muted fw-semibold fs-7">{{ $act->created_at->diffForHumans() }}@if($act->causer) · {{ $act->causer->name }}@endif</span>
															</div>
														</div>
													</div>
													@endforeach
													<div class="separator my-2"></div>
													<div class="menu-item px-3">
														<form method="POST" action="{{ route('admin.activity-logs.mark-read') }}" class="d-inline" id="kt_activities_mark_read_form">
															@csrf
															<button type="submit" class="menu-link px-3 py-2 border-0 bg-transparent w-100 text-start">
																<span class="menu-icon"><i class="ki-duotone ki-check-circle fs-2 text-success"><span class="path1"></span><span class="path2"></span></i></span>
																<span class="menu-title">Mark all as read</span>
															</button>
														</form>
													</div>
													<div class="menu-item px-3">
														<a href="#" class="menu-link px-3 py-2" id="kt_activities_toggle">
															<span class="menu-icon"><i class="ki-duotone ki-abstract-26 fs-2"><span class="path1"></span><span class="path2"></span></i></span>
															<span class="menu-title">View all activities</span>
														</a>
													</div>
												@else
													<div class="menu-item px-3 py-2">
														<span class="text-muted fs-7">No activity yet.</span>
													</div>
													<div class="separator my-2"></div>
													<div class="menu-item px-3">
														<a href="#" class="menu-link px-3 py-2" id="kt_activities_toggle">
															<span class="menu-icon"><i class="ki-duotone ki-abstract-26 fs-2"><span class="path1"></span><span class="path2"></span></i></span>
															<span class="menu-title">Open Activity Log</span>
														</a>
													</div>
												@endif
											</div>
										</div>
									</div>
									<!--end::Activity Logs dropdown-->
									<!--begin::User menu-->
									<div class="d-flex align-items-center" id="kt_header_user_menu_toggle">
										<!--begin::Menu wrapper-->
										<div class="cursor-pointer symbol symbol-35px symbol-md-40px" data-kt-menu-trigger="{default: 'click', lg: 'hover'}" data-kt-menu-attach="parent" data-kt-menu-placement="bottom-end">
											@if(Auth::user()->avatar)
												<img src="{{ asset(Auth::user()->avatar) }}" class="rounded-3" alt="user">
											@else
												<span class="symbol-label bg-light-primary text-primary fs-4 fw-bold rounded-3">{{ Auth::user()->initials }}</span>
											@endif
										</div>
										<!--begin::User account menu-->
										<div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-800 menu-state-bg menu-state-color fw-semibold py-4 fs-6 w-275px" data-kt-menu="true">
											<!--begin::Menu item-->
											<div class="menu-item px-3">
												<div class="menu-content d-flex align-items-center px-3">
													<!--begin::Avatar-->
													<div class="symbol symbol-50px me-5">
														@if(Auth::user()->avatar)
															<img alt="Logo" src="{{ asset(Auth::user()->avatar) }}">
														@else
															<span class="symbol-label bg-light-primary text-primary fs-2 fw-bold">{{ Auth::user()->initials }}</span>
														@endif
													</div>
													<!--end::Avatar-->
													<!--begin::Username-->
													<div class="d-flex flex-column">
														<div class="fw-bold d-flex align-items-center fs-5">{{ Auth::user()->name ?? 'User' }}
														<!-- <span class="badge badge-light-success fw-bold fs-8 px-2 py-1 ms-2">Admin</span> -->
													</div>
														<a href="#" class="fw-semibold text-muted text-hover-primary fs-7">{{ Auth::user()->email ?? '' }}</a>
													</div>
													<!--end::Username-->
												</div>
											</div>
											<!--end::Menu item-->
											<!--begin::Menu separator-->
											<div class="separator my-2"></div>
											<!--end::Menu separator-->
											<!--begin::Menu item - Profil-->
											<div class="menu-item px-5">
												<a href="{{ route('admin.user-profile.overview') }}" class="menu-link px-5">{{ __('userprofile::userprofile.page_title_my_profile') }}</a>
											</div>
											<!--end::Menu item-->
											<!--begin::Menu item-->
											<div class="menu-item px-5" data-kt-menu-trigger="{default: 'click', lg: 'hover'}" data-kt-menu-placement="left-start" data-kt-menu-offset="-15px, 0">
												<a href="#" class="menu-link px-5">
													<span class="menu-title position-relative">{{ __('admin.language') }}
													@if(isset($languages[$currentLanguage]))
														<span class="fs-8 rounded bg-light px-3 py-2 position-absolute translate-middle-y top-50 end-0">{{ $languages[$currentLanguage]['name'] }}
														<img class="w-15px h-15px rounded-1 ms-2" src="{{ asset('admin-default/assets/media/flags/' . $languages[$currentLanguage]['flag']) }}" alt=""></span>
													@endif
													</span>
												</a>
												<!--begin::Menu sub-->
												<div class="menu-sub menu-sub-dropdown w-175px py-4">
													@foreach($enabledLanguages as $lang)
														@if(isset($languages[$lang]))
															<!--begin::Menu item-->
															<div class="menu-item px-3">
																<a href="{{ route('admin.language.switch', $lang) }}" class="menu-link d-flex px-5 {{ $currentLanguage === $lang ? 'active' : '' }}">
																	<span class="symbol symbol-20px me-4">
																		<img class="rounded-1" src="{{ asset('admin-default/assets/media/flags/' . $languages[$lang]['flag']) }}" alt="">
																	</span>{{ $languages[$lang]['name'] }}</a>
															</div>
															<!--end::Menu item-->
														@endif
													@endforeach
												</div>
												<!--end::Menu sub-->
											</div>
											<!--end::Menu item-->
											<!--begin::Menu separator-->
											<div class="separator my-2"></div>
											<!--end::Menu separator-->
											<!--begin::Menu item-->
											<div class="menu-item px-5">
												<a href="{{ route('logout') }}" class="menu-link px-5" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">{{ __('admin.logout') }}</a>
												<form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
													@csrf
												</form>
											</div>
											<!--end::Menu item-->
										</div>
										<!--end::User account menu-->
										<!--end::Menu wrapper-->
									</div>
									<!--end::User menu-->
								</div>
								<!--end::Action group-->
							</div>
							<!--end::Toolbar container-->
						</div>
						<!--end::Toolbar-->
					</div>
					<!--end::Header-->
