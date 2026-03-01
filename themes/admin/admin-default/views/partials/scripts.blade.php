		<!--begin::Javascript-->
		<script>var hostUrl = "{{ asset('admin-default/assets/') }}/";</script>
		<!--begin::Global Javascript Bundle(mandatory for all pages)-->
		<script src="{{ asset('admin-default/assets/plugins/global/plugins.bundle.js') }}"></script>
		@stack('vendor-scripts')
		<script src="{{ asset('admin-default/assets/js/scripts.bundle.js') }}"></script>
		<!--end::Global Javascript Bundle-->
		<!--begin::SweetAlert2 (toast poruke)-->
		<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
		<!--end::SweetAlert2-->
		<!--begin::Vendors Javascript(used for this page only)-->
		<script src="{{ asset('admin-default/assets/plugins/custom/fullcalendar/fullcalendar.bundle.js') }}"></script>
		<script src="https://cdn.amcharts.com/lib/5/index.js"></script>
		<script src="https://cdn.amcharts.com/lib/5/xy.js"></script>
		<script src="https://cdn.amcharts.com/lib/5/percent.js"></script>
		<script src="https://cdn.amcharts.com/lib/5/radar.js"></script>
		<script src="https://cdn.amcharts.com/lib/5/themes/Animated.js"></script>
		<script src="https://cdn.amcharts.com/lib/5/map.js"></script>
		<script src="https://cdn.amcharts.com/lib/5/geodata/worldLow.js"></script>
		<script src="https://cdn.amcharts.com/lib/5/geodata/continentsLow.js"></script>
		<script src="https://cdn.amcharts.com/lib/5/geodata/usaLow.js"></script>
		<script src="https://cdn.amcharts.com/lib/5/geodata/worldTimeZonesLow.js"></script>
		<script src="https://cdn.amcharts.com/lib/5/geodata/worldTimeZoneAreasLow.js"></script>
		<script src="{{ asset('admin-default/assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
		<!--end::Vendors Javascript-->
		<!--begin::Custom Javascript(used for this page only)-->
		<script src="{{ asset('admin-default/assets/js/widgets.bundle.js') }}"></script>
		<script src="{{ asset('admin-default/assets/js/custom/widgets.js') }}"></script>
		<script src="{{ asset('admin-default/assets/js/custom/apps/chat/chat.js') }}"></script>
		<script src="{{ asset('admin-default/assets/js/custom/utilities/modals/users-search.js') }}"></script>
		<!--end::Custom Javascript-->
		<!--begin::Activity Logs – Mark all as read (AJAX)-->
		<script>
		(function() {
			var form = document.getElementById('kt_activities_mark_read_form');
			var badge = document.getElementById('kt_activities_badge');
			if (!form) return;
			form.addEventListener('submit', function(e) {
				e.preventDefault();
				var token = form.querySelector('input[name="_token"]');
				var url = form.getAttribute('action');
				var body = new FormData(form);
				fetch(url, {
					method: 'POST',
					body: body,
					headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
				}).then(function(res) { return res.json(); }).then(function(data) {
					if (data && data.success && badge) badge.remove();
				}).catch(function() {});
			});
		})();
		</script>
		<!--end::Activity Logs – Mark all as read-->
		<!--begin::Global search (admin toolbar)-->
		<script>
		(function() {
			var searchUrl = "{{ route('admin.search') }}";
			var minLength = {{ config('global-search.min_length', 2) }};
			var wrapper = document.getElementById('kt_global_search_wrapper');
			var input = document.getElementById('kt_global_search_input');
			var dropdown = document.getElementById('kt_global_search_dropdown');
			var resultsEl = document.getElementById('kt_global_search_results');
			var emptyEl = document.getElementById('kt_global_search_empty');
			var spinner = document.getElementById('kt_global_search_spinner');
			var debounceTimer;

			if (!wrapper || !input || !dropdown) return;

			function hideDropdown() {
				dropdown.classList.add('d-none');
			}
			function showDropdown() {
				dropdown.classList.remove('d-none');
			}

			function renderResults(data) {
				resultsEl.innerHTML = '';
				var results = (data && data.results) ? data.results : [];
				if (results.length === 0) {
					emptyEl.classList.remove('d-none');
					resultsEl.classList.add('d-none');
				} else {
					emptyEl.classList.add('d-none');
					resultsEl.classList.remove('d-none');
					results.forEach(function(r) {
						var a = document.createElement('a');
						a.href = r.url || '#';
						a.className = 'dropdown-item d-flex align-items-center gap-2 px-4 py-3 border-bottom border-gray-200';
						a.innerHTML = '<span class="badge badge-light-primary fs-8">' + (r.type || '') + '</span> <span class="text-gray-800">' + (r.title || '') + '</span>';
						a.addEventListener('click', function(e) {
							if (r.url) return;
							e.preventDefault();
						});
						resultsEl.appendChild(a);
					});
				}
				showDropdown();
			}

			function doSearch() {
				var q = (input.value || '').trim();
				if (q.length < minLength) {
					hideDropdown();
					return;
				}
				spinner.classList.remove('d-none');
				fetch(searchUrl + '?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
					.then(function(res) { return res.json(); })
					.then(function(data) {
						renderResults(data);
					})
					.catch(function() { renderResults({ results: [] }); })
					.finally(function() { spinner.classList.add('d-none'); });
			}

			input.addEventListener('input', function() {
				clearTimeout(debounceTimer);
				debounceTimer = setTimeout(doSearch, 300);
			});
			input.addEventListener('focus', function() {
				if ((input.value || '').trim().length >= minLength) doSearch();
			});
			input.addEventListener('keydown', function(e) {
				if (e.key === 'Escape') hideDropdown();
			});

			document.addEventListener('click', function(e) {
				if (wrapper.contains(e.target)) return;
				hideDropdown();
			});
		})();
		</script>
		<!--end::Global search-->
		<!--begin::Menu drawer functionality when minimized-->
		<script>
		(function() {
			document.addEventListener('DOMContentLoaded', function() {
				var aside = document.getElementById('kt_aside');
				if (!aside) return;
				
				// Proveri da li je menu minimized - meni je uvek minimiziran
				function isMinimized() {
					return true; // Meni je uvek minimiziran
				}
				
				// Kreiraj drawer element
				function createDrawer() {
					var drawer = document.getElementById('kt_aside_submenu_drawer');
					if (drawer) return drawer;
					
					drawer = document.createElement('div');
					drawer.id = 'kt_aside_submenu_drawer';
					drawer.className = 'menu-sub-drawer';
					drawer.innerHTML = '<button class="drawer-close" aria-label="Close"></button><strong class="drawer-title"></strong><ul class="drawer-menu"></ul>';
					document.body.appendChild(drawer);
					
					// Close button handler
					var closeBtn = drawer.querySelector('.drawer-close');
					if (closeBtn) {
						closeBtn.addEventListener('click', function(e) {
							e.preventDefault();
							closeDrawer();
						});
					}
					
					// Close on outside click
					document.addEventListener('click', function(e) {
						if (!drawer.contains(e.target) && !aside.contains(e.target)) {
							closeDrawer();
						}
					});
					
					return drawer;
				}
				
				// Otvori drawer sa submenu - Magento stil sa grupama
				function openDrawer(menuItem, submenu) {
					if (!isMinimized()) return;
					
					var drawer = createDrawer();
					var title = menuItem.querySelector('.menu-title');
					var titleText = title ? title.textContent.trim() : 'Menu';
					
					drawer.querySelector('.drawer-title').textContent = titleText;
					
					var menuList = drawer.querySelector('.drawer-menu');
					menuList.innerHTML = '';
					
					// Kopiraj submenu items - podrška za grupe kao u Magento
					var submenuItems = submenu.querySelectorAll('.menu-item');
					var currentGroup = null;
					
					submenuItems.forEach(function(item) {
						var link = item.querySelector('.menu-link');
						if (!link) return;
						
						var linkText = link.querySelector('.menu-title');
						var linkHref = link.getAttribute('href') || '#';
						var isActive = link.classList.contains('active');
						
						// Proveri da li item ima nested submenu (grupa)
						var nestedSubmenu = item.querySelector('.menu-sub');
						if (nestedSubmenu) {
							// Kreiraj grupu kao u Magento
							var groupTitle = linkText ? linkText.textContent.trim() : 'Group';
							var groupLi = document.createElement('li');
							groupLi.className = 'drawer-group';
							
							var groupTitleEl = document.createElement('strong');
							groupTitleEl.className = 'submenu-group-title';
							groupTitleEl.textContent = groupTitle;
							groupLi.appendChild(groupTitleEl);
							
							var groupUl = document.createElement('ul');
							groupUl.setAttribute('role', 'menu');
							
							// Dodaj items iz nested submenu
							var nestedItems = nestedSubmenu.querySelectorAll('.menu-item');
							nestedItems.forEach(function(nestedItem) {
								var nestedLink = nestedItem.querySelector('.menu-link');
								if (!nestedLink) return;
								
								var nestedLinkText = nestedLink.querySelector('.menu-title');
								var nestedLinkHref = nestedLink.getAttribute('href') || '#';
								var nestedIsActive = nestedLink.classList.contains('active');
								
								var nestedLi = document.createElement('li');
								nestedLi.setAttribute('role', 'menu-item');
								var nestedA = document.createElement('a');
								nestedA.href = nestedLinkHref;
								nestedA.className = nestedIsActive ? 'active' : '';
								nestedA.textContent = nestedLinkText ? nestedLinkText.textContent.trim() : '';
								nestedLi.appendChild(nestedA);
								groupUl.appendChild(nestedLi);
							});
							
							groupLi.appendChild(groupUl);
							menuList.appendChild(groupLi);
						} else {
							// Običan menu item bez grupe
							var li = document.createElement('li');
							li.setAttribute('role', 'menu-item');
							var a = document.createElement('a');
							a.href = linkHref;
							a.className = isActive ? 'active' : '';
							a.textContent = linkText ? linkText.textContent.trim() : '';
							li.appendChild(a);
							menuList.appendChild(li);
						}
					});
					
					// Osiguraj da drawer postoji u DOM-u pre dodavanja klase
					if (!drawer.parentNode) {
						document.body.appendChild(drawer);
					}
					
					// Koristi requestAnimationFrame da osiguraš da se tranzicija pokrene
					requestAnimationFrame(function() {
						requestAnimationFrame(function() {
							drawer.classList.add('show');
						});
					});
				}
				
				// Zatvori drawer
				function closeDrawer() {
					var drawer = document.getElementById('kt_aside_submenu_drawer');
					if (drawer) {
						drawer.classList.remove('show');
					}
				}
				
				// Osluškuj klikove na menu items sa dropdown-om
				var menuItems = aside.querySelectorAll('.menu-item[data-kt-menu-trigger]');
				menuItems.forEach(function(menuItem) {
					var menuLink = menuItem.querySelector('.menu-link');
					var submenu = menuItem.querySelector('.menu-sub');
					
					if (!menuLink || !submenu) return;
					
					menuLink.addEventListener('click', function(e) {
						if (!isMinimized()) return;
						
						e.preventDefault();
						e.stopPropagation();
						
						// Proveri da li je drawer već otvoren za ovaj item
						var drawer = document.getElementById('kt_aside_submenu_drawer');
						if (drawer && drawer.classList.contains('show')) {
							// Ako je isti item, zatvori drawer
							var currentTitle = drawer.querySelector('.drawer-title').textContent;
							var itemTitle = menuItem.querySelector('.menu-title');
							if (itemTitle && itemTitle.textContent.trim() === currentTitle) {
								closeDrawer();
								return;
							}
						}
						
						openDrawer(menuItem, submenu);
					});
				});
				
				// Meni je uvek minimiziran, nema potrebe za observer-om
			});
		})();
		</script>
		<!--end::Menu drawer functionality-->
		<!--begin::Sitemap tip (dynamic inject + event delegation)-->
		<script>
		(function() {
			window.showSitemapTip = function() {
				var t = document.getElementById('sitemap-tip-template');
				var container = document.getElementById('kt_content_container');
				if (!t || !t.content || !container) return;
				var clone = t.content.cloneNode(true);
				container.insertBefore(clone, container.firstChild);
			};
			document.addEventListener('click', function(e) {
				var btn = e.target.closest('.sitemap-regenerate-btn');
				if (!btn) return;
				e.preventDefault();
				var alertEl = btn.closest('.sitemap-tip-alert');
				var token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
				if (!token) return;
				var text = btn.querySelector('.btn-text');
				var loading = btn.querySelector('.btn-loading');
				if (text) text.classList.add('d-none');
				if (loading) loading.classList.remove('d-none');
				btn.disabled = true;
				fetch(btn.dataset.url || '', {
					method: 'POST',
					headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'Content-Type': 'application/json' },
					body: '{}'
				}).then(function(r) { return r.json(); }).then(function(data) {
					if (data.success && alertEl) {
						alertEl.classList.remove('alert-info');
						alertEl.classList.add('alert-success');
						alertEl.innerHTML = '<div><strong>' + (data.message || '') + '</strong></div><button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
					}
				}).catch(function() {
					if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: 'Error', text: 'Regeneration failed.' });
				}).finally(function() {
					btn.disabled = false;
					if (text) text.classList.remove('d-none');
					if (loading) loading.classList.add('d-none');
				});
			});
		})();
		</script>
		<!--end::Sitemap tip-->
		<!--end::Javascript-->
	</body>
