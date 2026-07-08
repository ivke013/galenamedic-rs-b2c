					<div id="kt_header" style="" class="header align-items-stretch">
						<!--begin::Toolbar-->
						<div class="toolbar d-flex align-items-stretch">
							<!--begin::Toolbar container-->
							<div class="container-fluid py-6 py-lg-0 d-flex flex-column flex-lg-row align-items-center">
								<!--begin::Page title + breadcrumb (leva strana)-->
								<?php if (! empty(trim($__env->yieldContent('toolbar')))): ?>
								<div class="page-title d-flex justify-content-center flex-column me-5 flex-shrink-0">
									<?php echo $__env->yieldContent('toolbar'); ?>
								</div>
								<?php else: ?>
								<div class="page-title d-flex justify-content-center flex-column me-5 flex-shrink-0">
									<h1 class="d-flex flex-column text-dark fw-bold fs-3 mb-0"><?php echo e($pageTitle ?? __('admin.dashboard')); ?></h1>
									<ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 pt-1">
										<li class="breadcrumb-item text-muted">
											<a href="<?php echo e(route('dashboard')); ?>" class="text-muted text-hover-primary"><?php echo e(__('admin.dashboard')); ?></a>
										</li>
									</ul>
								</div>
								<?php endif; ?>
								<!--end::Page title + breadcrumb-->
								<!--begin::Search (centar)-->
								<div class="d-flex align-items-center justify-content-center flex-grow-1 px-3">
									<div class="d-flex align-items-center w-200px w-lg-250px position-relative" id="kt_global_search_wrapper">
										<div class="w-100 position-relative">
											<i class="ki-duotone ki-magnifier fs-2 position-absolute top-50 translate-middle-y ms-3 text-gray-500 z-index-1">
												<span class="path1"></span>
												<span class="path2"></span>
											</i>
											<input type="text" class="form-control form-control-solid form-control-sm ps-10 pe-10 h-40px" id="kt_global_search_input" name="q" value="<?php echo e(request('q')); ?>" placeholder="<?php echo e(__('admin.search_placeholder')); ?>" maxlength="100" autocomplete="off" />
											<span class="position-absolute top-50 end-0 translate-middle-y me-2 d-none" id="kt_global_search_spinner">
												<span class="spinner-border spinner-border-sm text-gray-500"></span>
											</span>
										</div>
										<div id="kt_global_search_dropdown" class="dropdown-menu w-100 min-w-300px p-0 mt-2 d-none shadow show" style="position: absolute; left: 0; top: 100%; z-index: 1050;">
											<div id="kt_global_search_results" style="max-height: 320px; overflow-y: auto;"></div>
											<div id="kt_global_search_empty" class="text-muted px-4 py-3 fs-7 d-none"><?php echo e(__('admin.search_no_results')); ?></div>
										</div>
									</div>
								</div>
								<!--end::Search-->
								<!--begin::Action group (desna strana) - theme, language, itd. -->
								<div class="d-flex align-items-center gap-2 gap-lg-3 pe-0 flex-shrink-0">
									<!--begin::Theme mode (sakriveno u view-only modu profila drugog korisnika)-->
									<?php if (! (!empty($viewUserMode ?? false))): ?>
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
									<?php endif; ?>
									<!--end::Theme mode-->
									<!--begin::Language-->
									<?php
										$localeService = app(\App\Services\Localization\LocaleService::class);
										$enabledLanguages = $localeService->getAdminEnabledLanguages();
										$currentLanguage = app()->getLocale();
										$languages = [
											'en' => ['name' => 'English', 'flag' => 'united-states.svg'],
											'sr' => ['name' => 'Srpski', 'flag' => 'serbia.svg'],
										];
									?>
									<div class="d-flex align-items-center">
										<!--begin::Menu toggle-->
										<a href="#" class="btn btn-icon btn-custom btn-icon-muted btn-active-light btn-active-color-primary w-30px h-30px w-md-40px h-md-40px" data-kt-menu-trigger="{default:'click', lg: 'hover'}" data-kt-menu-attach="parent" data-kt-menu-placement="bottom-end">
											<?php if(isset($languages[$currentLanguage])): ?>
												<img class="w-20px h-20px rounded-1" src="<?php echo e(asset('admin-default/assets/media/flags/' . $languages[$currentLanguage]['flag'])); ?>" alt="<?php echo e($languages[$currentLanguage]['name']); ?>">
											<?php else: ?>
												<i class="ki-duotone ki-abstract-26 fs-2 fs-md-1">
													<span class="path1"></span>
													<span class="path2"></span>
												</i>
											<?php endif; ?>
										</a>
										<!--begin::Menu toggle-->
										<!--begin::Menu-->
										<div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-title-gray-700 menu-icon-gray-500 menu-active-bg menu-state-color fw-semibold py-4 fs-base w-175px" data-kt-menu="true">
											<?php $__currentLoopData = $enabledLanguages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $lang): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
												<?php if(isset($languages[$lang])): ?>
													<!--begin::Menu item-->
													<div class="menu-item px-3 my-0">
														<a href="<?php echo e(route('admin.language.switch', $lang)); ?>" class="menu-link px-3 py-2 <?php echo e($currentLanguage === $lang ? 'active' : ''); ?>">
															<span class="symbol symbol-20px me-4">
																<img class="rounded-1" src="<?php echo e(asset('admin-default/assets/media/flags/' . $languages[$lang]['flag'])); ?>" alt="<?php echo e($languages[$lang]['name']); ?>">
															</span>
															<span class="menu-title"><?php echo e($languages[$lang]['name']); ?></span>
														</a>
													</div>
													<!--end::Menu item-->
												<?php endif; ?>
											<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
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
												<?php if(isset($unread_count) && $unread_count > 0): ?>
													<span class="position-absolute top-0 start-100 translate-middle badge badge-circle badge-danger badge-sm" id="kt_activities_badge"><?php echo e($unread_count > 9 ? '9+' : $unread_count); ?></span>
												<?php endif; ?>
											</a>
											<div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-title-gray-700 menu-icon-gray-500 menu-active-bg menu-state-color fw-semibold py-4 fs-base w-350px" data-kt-menu="true">
												<div class="menu-item px-3">
													<div class="menu-content d-flex align-items-center px-3">
														<h4 class="fw-bold mb-0 fs-6">Activity Log</h4>
													</div>
												</div>
												<div class="separator my-2"></div>
												<?php if(isset($activities) && $activities->count() > 0): ?>
													<?php $__currentLoopData = $activities->take(5); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $act): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
													<?php
														$desc = strtolower($act->description);
														$actIcon = 'ki-abstract-26';
														$actClass = 'text-gray-500';
														if (stripos($desc, 'failed') !== false) { $actIcon = 'ki-information-5'; $actClass = 'text-danger'; }
														elseif (stripos($desc, 'registered') !== false) { $actIcon = 'ki-user-tick'; $actClass = 'text-info'; }
														elseif (stripos($desc, 'login') !== false || stripos($desc, 'logged') !== false) { $actIcon = 'ki-abstract-26'; $actClass = 'text-success'; }
													?>
													<div class="menu-item px-3 py-2">
														<div class="d-flex align-items-center">
															<span class="symbol symbol-25px me-3">
																<i class="ki-duotone <?php echo e($actIcon); ?> fs-4 <?php echo e($actClass); ?>"><span class="path1"></span><span class="path2"></span></i>
															</span>
															<div class="flex-grow-1 min-w-0">
																<span class="text-gray-800 text-hover-primary fw-semibold d-block truncate"><?php echo e($act->description); ?></span>
																<span class="text-muted fw-semibold fs-7"><?php echo e($act->created_at->diffForHumans()); ?><?php if($act->causer): ?> · <?php echo e($act->causer->name); ?><?php endif; ?></span>
															</div>
														</div>
													</div>
													<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
													<div class="separator my-2"></div>
													<div class="menu-item px-3">
														<form method="POST" action="<?php echo e(route('admin.activity-logs.mark-read')); ?>" class="d-inline" id="kt_activities_mark_read_form">
															<?php echo csrf_field(); ?>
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
												<?php else: ?>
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
												<?php endif; ?>
											</div>
										</div>
									</div>
									<!--end::Activity Logs dropdown-->
									<!--begin::User menu-->
									<div class="d-flex align-items-center" id="kt_header_user_menu_toggle">
										<!--begin::Menu wrapper-->
										<div class="cursor-pointer symbol symbol-35px symbol-md-40px" data-kt-menu-trigger="{default: 'click', lg: 'hover'}" data-kt-menu-attach="parent" data-kt-menu-placement="bottom-end">
											<?php if(Auth::user()->avatar): ?>
												<img src="<?php echo e(asset(Auth::user()->avatar)); ?>" class="rounded-3" alt="user">
											<?php else: ?>
												<span class="symbol-label bg-light-primary text-primary fs-4 fw-bold rounded-3"><?php echo e(Auth::user()->initials); ?></span>
											<?php endif; ?>
										</div>
										<!--begin::User account menu-->
										<div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-800 menu-state-bg menu-state-color fw-semibold py-4 fs-6 w-275px" data-kt-menu="true">
											<!--begin::Menu item-->
											<div class="menu-item px-3">
												<div class="menu-content d-flex align-items-center px-3">
													<!--begin::Avatar-->
													<div class="symbol symbol-50px me-5">
														<?php if(Auth::user()->avatar): ?>
															<img alt="Logo" src="<?php echo e(asset(Auth::user()->avatar)); ?>">
														<?php else: ?>
															<span class="symbol-label bg-light-primary text-primary fs-2 fw-bold"><?php echo e(Auth::user()->initials); ?></span>
														<?php endif; ?>
													</div>
													<!--end::Avatar-->
													<!--begin::Username-->
													<div class="d-flex flex-column">
														<div class="fw-bold d-flex align-items-center fs-5"><?php echo e(Auth::user()->name ?? 'User'); ?>

														<!-- <span class="badge badge-light-success fw-bold fs-8 px-2 py-1 ms-2">Admin</span> -->
													</div>
														<a href="#" class="fw-semibold text-muted text-hover-primary fs-7"><?php echo e(Auth::user()->email ?? ''); ?></a>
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
												<a href="<?php echo e(route('admin.user-profile.overview')); ?>" class="menu-link px-5"><?php echo e(__('userprofile::userprofile.page_title_my_profile')); ?></a>
											</div>
											<!--end::Menu item-->
											<!--begin::Menu item-->
											<div class="menu-item px-5" data-kt-menu-trigger="{default: 'click', lg: 'hover'}" data-kt-menu-placement="left-start" data-kt-menu-offset="-15px, 0">
												<a href="#" class="menu-link px-5">
													<span class="menu-title position-relative"><?php echo e(__('admin.language')); ?>

													<?php if(isset($languages[$currentLanguage])): ?>
														<span class="fs-8 rounded bg-light px-3 py-2 position-absolute translate-middle-y top-50 end-0"><?php echo e($languages[$currentLanguage]['name']); ?>

														<img class="w-15px h-15px rounded-1 ms-2" src="<?php echo e(asset('admin-default/assets/media/flags/' . $languages[$currentLanguage]['flag'])); ?>" alt=""></span>
													<?php endif; ?>
													</span>
												</a>
												<!--begin::Menu sub-->
												<div class="menu-sub menu-sub-dropdown w-175px py-4">
													<?php $__currentLoopData = $enabledLanguages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $lang): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
														<?php if(isset($languages[$lang])): ?>
															<!--begin::Menu item-->
															<div class="menu-item px-3">
																<a href="<?php echo e(route('admin.language.switch', $lang)); ?>" class="menu-link d-flex px-5 <?php echo e($currentLanguage === $lang ? 'active' : ''); ?>">
																	<span class="symbol symbol-20px me-4">
																		<img class="rounded-1" src="<?php echo e(asset('admin-default/assets/media/flags/' . $languages[$lang]['flag'])); ?>" alt="">
																	</span><?php echo e($languages[$lang]['name']); ?></a>
															</div>
															<!--end::Menu item-->
														<?php endif; ?>
													<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
												</div>
												<!--end::Menu sub-->
											</div>
											<!--end::Menu item-->
											<!--begin::Menu separator-->
											<div class="separator my-2"></div>
											<!--end::Menu separator-->
											<!--begin::Menu item-->
											<div class="menu-item px-5">
												<a href="<?php echo e(route('logout')); ?>" class="menu-link px-5" onclick="event.preventDefault(); document.getElementById('logout-form').submit();"><?php echo e(__('admin.logout')); ?></a>
												<form id="logout-form" action="<?php echo e(route('logout')); ?>" method="POST" style="display: none;">
													<?php echo csrf_field(); ?>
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
<?php /**PATH D:\Radni\B2C-main\themes/admin/admin-default/views/partials/header.blade.php ENDPATH**/ ?>