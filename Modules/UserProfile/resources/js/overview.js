/**
 * UserProfile Overview – stranica pregleda profila (admin)
 *
 * 1. Otvaranje taba (#tab-podesavanja ili #tab-bezbednost) iz URL hash-a
 * 2. Success toast (SweetAlert2)
 * 3. Tema (Light/Dark) i activity log
 * 4. Indikator jačine lozinke (Bezbednost tab)
 *
 * Konfiguracija: čita se iz <script type="application/json" id="user-profile-config"> (Blade šalje JSON).
 */

(function () {
	'use strict';

	var config = {};

	function getConfig() {
		if (Object.keys(config).length) return config;
		var el = document.getElementById('user-profile-config');
		if (!el || !el.textContent) return config;
		try {
			config = JSON.parse(el.textContent.trim()) || {};
		} catch (e) {}
		return config;
	}

	function init() {
		getConfig();
		openTabFromHash();
		syncTabHashToUrl();
		showSuccessToast();
		openEditProfileModalIfRequested();
		initThemeButtons();
		initPasswordStrength();
		initActivityFilters();
		initSecurityActivityFilters();
		initSettingsForm();
		initSecurityForms();
		initEditProfileForm();
	}

	var TAB_HASHES = ['#tab-pregled', '#tab-podesavanja', '#tab-aktivnost', '#tab-bezbednost'];

	/**
	 * Ako je u URL-u hash taba, aktivira taj tab (Bootstrap Tab).
	 * Koristi se posle redirect-a da korisnik ostane na tom tabu.
	 */
	function openTabFromHash() {
		var hash = window.location.hash;
		if (hash && TAB_HASHES.indexOf(hash) !== -1) {
			var tabEl = document.querySelector('a[href="' + hash + '"]');
			if (tabEl && typeof bootstrap !== 'undefined') {
				var tab = new bootstrap.Tab(tabEl);
				tab.show();
			}
		}
	}

	/**
	 * Na promenu taba (klik) ažurira URL hash (#tab-pregled, #tab-bezbednost, itd.).
	 */
	function syncTabHashToUrl() {
		var tabLinks = document.querySelectorAll('a[data-bs-toggle="tab"][href^="#tab-"]');
		tabLinks.forEach(function (link) {
			link.addEventListener('shown.bs.tab', function () {
				var href = this.getAttribute('href');
				if (href && window.location.hash !== href) {
					window.history.replaceState(null, '', window.location.pathname + window.location.search + href);
				}
			});
		});
	}

	/**
	 * Ako je redirect sa greškom validacije forme "Izmeni profil", otvori modal.
	 */
	function openEditProfileModalIfRequested() {
		if (!config.openEditProfileModal) return;
		var modalEl = document.getElementById('kt_modal_edit_profile');
		if (!modalEl || typeof bootstrap === 'undefined') return;
		var modal = new bootstrap.Modal(modalEl);
		modal.show();
	}

	/**
	 * Prikazuje flash success poruku kao SweetAlert2 toast (gore desno, 3 s).
	 */
	function showSuccessToast() {
		if (!config.successMessage) return;
		if (typeof Swal === 'undefined') return;
		Swal.fire({
			toast: true,
			position: 'top-end',
			icon: 'success',
			title: config.successMessage,
			showConfirmButton: false,
			timer: 3000,
			timerProgressBar: true
		});
	}

	/**
	 * Inicijalizuje dugmad Light/Dark u tabu Podešavanja:
	 * - Označava aktivno dugme prema trenutnoj temi (localStorage / data-bs-theme)
	 * - Na klik: menja temu (localStorage + document.documentElement), ažurira active klasu,
	 *   šalje POST na themeUpdateUrl da se promena zabeleži u activity logu
	 */
	function initThemeButtons() {
		var themeBtns = document.querySelectorAll('.profile-theme-btn');
		if (!themeBtns.length) return;

		var currentTheme = document.documentElement.getAttribute('data-bs-theme') ||
			(localStorage.getItem('data-bs-theme') || 'light');

		themeBtns.forEach(function (btn) {
			if (btn.getAttribute('data-theme') === currentTheme) {
				btn.classList.add('active');
			}
			btn.addEventListener('click', function () {
				var theme = this.getAttribute('data-theme');
				// Primeni temu odmah u UI
				localStorage.setItem('data-bs-theme', theme);
				localStorage.setItem('data-bs-theme-mode', theme);
				document.documentElement.setAttribute('data-bs-theme', theme);
				themeBtns.forEach(function (b) { b.classList.remove('active'); });
				this.classList.add('active');
				// Zabeleži promenu na backend (activity log)
				if (config.themeUpdateUrl && config.csrfToken) {
					fetch(config.themeUpdateUrl, {
						method: 'POST',
						headers: {
							'Content-Type': 'application/json',
							'X-CSRF-TOKEN': config.csrfToken,
							'Accept': 'application/json'
						},
						body: JSON.stringify({ theme: theme })
					});
				}
			});
		});
	}

	/**
	 * Indikator jačine lozinke: event delegation na document, ažurira bar i text kad se unosi u #password-new.
	 */
	function initPasswordStrength() {
		var labels = {
			weak: config.strengthWeak || 'Weak',
			medium: config.strengthMedium || 'Medium',
			strong: config.strengthStrong || 'Strong'
		};
		var barColors = { weak: '#f1416c', medium: '#ffc107', strong: '#50cd89' };

		function scorePassword(pwd) {
			var score = 0;
			if (!pwd) return { score: 0, level: 'weak' };
			if (pwd.length >= 8) score += 25;
			if (pwd.length >= 12) score += 15;
			if (/[a-z]/.test(pwd) && /[A-Z]/.test(pwd)) score += 20;
			if (/\d/.test(pwd)) score += 20;
			if (/[^a-zA-Z0-9]/.test(pwd)) score += 20;
			var level = score < 40 ? 'weak' : score < 70 ? 'medium' : 'strong';
			var percent = Math.min(100, score);
			return { score: percent, level: level };
		}

		function updateStrength(inputEl) {
			var bar = document.getElementById('password-strength-bar');
			var text = document.getElementById('password-strength-text');
			if (!bar || !text) return;

			var result = scorePassword(inputEl ? inputEl.value : '');
			bar.style.width = result.score + '%';
			bar.setAttribute('aria-valuenow', result.score);

			if (!inputEl || inputEl.value.length === 0) {
				text.textContent = '—';
				text.style.color = '';
				bar.style.backgroundColor = '#e4e6ef';
			} else {
				text.textContent = labels[result.level];
				text.style.color = barColors[result.level];
				bar.style.backgroundColor = barColors[result.level];
			}
		}

		document.addEventListener('input', function (e) {
			if (e.target.id === 'password-new') updateStrength(e.target);
		});
		document.addEventListener('change', function (e) {
			if (e.target.id === 'password-new') updateStrength(e.target);
		});

		var input = document.getElementById('password-new');
		if (input) updateStrength(input);
	}

	/**
	 * Aktivnost tab: filter dugmad + datum (Od/Do). Učitava timeline preko AJAX-a bez osvežavanja stranice.
	 */
	function initActivityFilters() {
		var container = document.getElementById('activity-timeline-container');
		var filterBtns = document.querySelectorAll('.activity-filter-btn');
		var dateFrom = document.getElementById('activity-date-from');
		var dateTo = document.getElementById('activity-date-to');
		if (!container || !config.activityDataUrl) return;

		var currentFilter = null;
		filterBtns.forEach(function (btn) {
			if (btn.classList.contains('btn-primary')) currentFilter = btn.getAttribute('data-activity-filter');
		});
		if (!currentFilter) currentFilter = 'all';

		function setActiveFilter(filter) {
			currentFilter = filter;
			filterBtns.forEach(function (btn) {
				var f = btn.getAttribute('data-activity-filter');
				btn.classList.remove('btn-primary', 'btn-light-primary');
				btn.classList.add(f === filter ? 'btn-primary' : 'btn-light-primary');
			});
		}

		function loadActivity() {
			var params = new URLSearchParams();
			params.set('activity_filter', currentFilter);
			if (dateFrom && dateFrom.value) params.set('date_from', dateFrom.value);
			if (dateTo && dateTo.value) params.set('date_to', dateTo.value);
			var url = config.activityDataUrl + '?' + params.toString();
			container.style.opacity = '0.6';
			container.style.pointerEvents = 'none';
			fetch(url, { headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' } })
				.then(function (r) { return r.text(); })
				.then(function (html) {
					container.innerHTML = html;
					container.style.opacity = '';
					container.style.pointerEvents = '';
				})
				.catch(function () {
					container.innerHTML = '<div class="text-center py-10 text-danger">' + (config.activityLoadError || '') + '</div>';
					container.style.opacity = '';
					container.style.pointerEvents = '';
				});
		}

		filterBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var filter = this.getAttribute('data-activity-filter');
				setActiveFilter(filter);
				loadActivity();
			});
		});
		function setMaxToToday() {
			var today = new Date().toISOString().split('T')[0];
			if (dateFrom) dateFrom.setAttribute('max', today);
			if (dateTo) dateTo.setAttribute('max', today);
		}
		function syncDateBounds() {
			setMaxToToday();
			var fromVal = dateFrom && dateFrom.value;
			var toVal = dateTo && dateTo.value;
			if (dateTo) dateTo.setAttribute('min', fromVal || '');
			if (dateFrom) dateFrom.setAttribute('max', toVal || (new Date().toISOString().split('T')[0]));
			if (fromVal && toVal && toVal < fromVal) {
				if (dateTo) dateTo.value = fromVal;
			}
			if (toVal && fromVal && fromVal > toVal) {
				if (dateFrom) dateFrom.value = toVal;
			}
		}
		if (dateFrom) {
			dateFrom.addEventListener('change', function () { syncDateBounds(); loadActivity(); });
			dateFrom.addEventListener('input', syncDateBounds);
		}
		if (dateTo) {
			dateTo.addEventListener('change', function () { syncDateBounds(); loadActivity(); });
			dateTo.addEventListener('input', syncDateBounds);
		}
		syncDateBounds();
		var resetBtn = document.getElementById('activity-filter-reset');
		if (resetBtn) {
			resetBtn.addEventListener('click', function () {
				setActiveFilter('all');
				if (dateFrom) dateFrom.value = '';
				if (dateTo) dateTo.value = '';
				syncDateBounds();
				loadActivity();
			});
		}
	}

	/**
	 * Bezbednost tab: filter (datum Od/Do, tip događaja) i paginacija za listu bezbednosnih aktivnosti.
	 * Učitava sadržaj preko AJAX-a u #security-activities-container.
	 */
	function initSecurityActivityFilters() {
		var container = document.getElementById('security-activities-container');
		var dateFrom = document.getElementById('security-activity-date-from');
		var dateTo = document.getElementById('security-activity-date-to');
		var eventTypeSelect = document.getElementById('security-activity-event-type');
		var applyBtn = document.getElementById('security-activity-apply');
		var resetBtn = document.getElementById('security-activity-reset');
		if (!container || !config.securityActivityDataUrl) return;

		var currentPage = 1;

		function setMaxToToday() {
			var today = new Date().toISOString().split('T')[0];
			if (dateFrom) dateFrom.setAttribute('max', today);
			if (dateTo) dateTo.setAttribute('max', today);
		}
		function syncDateBounds() {
			setMaxToToday();
			var fromVal = dateFrom && dateFrom.value;
			var toVal = dateTo && dateTo.value;
			if (dateTo) dateTo.setAttribute('min', fromVal || '');
			if (dateFrom) dateFrom.setAttribute('max', toVal || (new Date().toISOString().split('T')[0]));
			if (fromVal && toVal && toVal < fromVal) {
				if (dateTo) dateTo.value = fromVal;
			}
			if (toVal && fromVal && fromVal > toVal) {
				if (dateFrom) dateFrom.value = toVal;
			}
		}
		if (dateFrom) {
			dateFrom.addEventListener('change', syncDateBounds);
			dateFrom.addEventListener('input', syncDateBounds);
		}
		if (dateTo) {
			dateTo.addEventListener('change', syncDateBounds);
			dateTo.addEventListener('input', syncDateBounds);
		}
		syncDateBounds();

		function loadSecurityActivities(page) {
			currentPage = page || 1;
			var params = new URLSearchParams();
			params.set('page', String(currentPage));
			if (dateFrom && dateFrom.value) params.set('date_from', dateFrom.value);
			if (dateTo && dateTo.value) params.set('date_to', dateTo.value);
			if (eventTypeSelect && eventTypeSelect.value) params.set('event_type', eventTypeSelect.value);
			var url = config.securityActivityDataUrl + '?' + params.toString();
			container.style.opacity = '0.6';
			container.style.pointerEvents = 'none';
			fetch(url, { headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' } })
				.then(function (r) { return r.text(); })
				.then(function (html) {
					container.innerHTML = html;
					container.style.opacity = '';
					container.style.pointerEvents = '';
				})
				.catch(function () {
					container.innerHTML = '<div class="text-center py-10 text-danger">' + (config.activityLoadError || '') + '</div>';
					container.style.opacity = '';
					container.style.pointerEvents = '';
				});
		}

		if (applyBtn) {
			applyBtn.addEventListener('click', function () {
				currentPage = 1;
				loadSecurityActivities(1);
			});
		}
		if (resetBtn) {
			resetBtn.addEventListener('click', function () {
				if (dateFrom) dateFrom.value = '';
				if (dateTo) dateTo.value = '';
				if (eventTypeSelect) eventTypeSelect.value = '';
				syncDateBounds();
				loadSecurityActivities(1);
			});
		}

		container.addEventListener('click', function (e) {
			var link = e.target && e.target.closest && e.target.closest('.security-activity-page-link');
			if (!link || link.hasAttribute('aria-disabled')) return;
			e.preventDefault();
			var page = link.getAttribute('data-page');
			if (page) loadSecurityActivities(parseInt(page, 10));
		});
	}

	/**
	 * Osvežava timeline u tabu Aktivnost (npr. posle čuvanja podešavanja) bez osvežavanja stranice.
	 * Koristi trenutni filter i datume iz DOM-a.
	 */
	function refreshActivityTimeline() {
		var container = document.getElementById('activity-timeline-container');
		if (!container || !config.activityDataUrl) return;
		var filter = 'all';
		var filterBtns = document.querySelectorAll('.activity-filter-btn');
		for (var i = 0; i < filterBtns.length; i++) {
			if (filterBtns[i].classList.contains('btn-primary')) {
				filter = filterBtns[i].getAttribute('data-activity-filter');
				break;
			}
		}
		var dateFromEl = document.getElementById('activity-date-from');
		var dateToEl = document.getElementById('activity-date-to');
		var params = new URLSearchParams();
		params.set('activity_filter', filter);
		if (dateFromEl && dateFromEl.value) params.set('date_from', dateFromEl.value);
		if (dateToEl && dateToEl.value) params.set('date_to', dateToEl.value);
		fetch(config.activityDataUrl + '?' + params.toString(), { headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' } })
			.then(function (r) { return r.text(); })
			.then(function (html) { container.innerHTML = html; })
			.catch(function () {});
	}

	/**
	 * Tab Bezbednost: sve forme sa klasom security-ajax-form šalju se preko AJAX-a (osim revoke-all koja ostaje puni submit).
	 * data-confirm: prikazuje confirm() pre slanja. Uspeh: toast; data.refresh → reload sa #tab-bezbednost; data.session_id → ukloni red iz tabele.
	 */
	function initSecurityForms() {
		var tab = document.getElementById('tab-bezbednost');
		if (!tab || !config.csrfToken) return;

		tab.addEventListener('submit', function (e) {
			var form = e.target;
			if (!form || form.method.toLowerCase() !== 'post' || !form.classList.contains('security-ajax-form')) return;
			if (form.getAttribute('action') && form.getAttribute('action').indexOf('revoke-all') !== -1) return;

			e.preventDefault();
			var confirmMsg = form.getAttribute('data-confirm');
			if (confirmMsg && !confirm(confirmMsg)) return;

			var submitBtn = form.querySelector('button[type="submit"]');
			var originalHtml = submitBtn ? submitBtn.innerHTML : '';
			if (submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = submitBtn.dataset.loadingText || config.securityLoadingText || ''; }

			var body = new FormData(form);
			var url = form.getAttribute('action');
			var method = (form.querySelector('input[name="_method"]') || {}).value || 'POST';
			if (method.toUpperCase() === 'DELETE') body.append('_method', 'DELETE');

			fetch(url, {
				method: 'POST',
				body: body,
				headers: {
					'X-Requested-With': 'XMLHttpRequest',
					'Accept': 'application/json',
					'X-CSRF-TOKEN': config.csrfToken
				}
			})
				.then(function (r) {
					if (r.ok) return r.json();
					return r.json().then(function (data) { throw { status: r.status, data: data }; });
				})
				.then(function (data) {
					if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = originalHtml; }
					var msg = (data && data.message) ? data.message : '';
					if (msg && typeof Swal !== 'undefined') {
						Swal.fire({
							toast: true,
							position: 'top-end',
							icon: 'success',
							title: msg,
							showConfirmButton: false,
							timer: 3000,
							timerProgressBar: true
						});
					}
					if (data && data.session_id) {
						var row = document.querySelector('tr[data-session-id="' + data.session_id + '"]');
						if (row) row.remove();
					}
					if (data && data.refresh) {
						window.location.href = window.location.pathname + window.location.search + '#tab-bezbednost';
						window.location.reload();
					} else {
						refreshActivityTimeline();
					}
				})
				.catch(function (err) {
					if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = originalHtml; }
					var msg = (err && err.data && err.data.message) ? err.data.message : (config.errorGeneric || '');
					if (err && err.data && err.data.errors) {
						var k = Object.keys(err.data.errors)[0];
						if (k) msg = err.data.errors[k][0];
					}
					if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: msg });
					else alert(msg);
				});
		});
	}

	/**
	 * Modal Izmeni profil: forma se šalje preko AJAX-a. Ažurira ime, email i avatar u headeru, osvežava activity log, toast.
	 */
	function initEditProfileForm() {
		var form = document.getElementById('kt_modal_edit_profile_form');
		var modalEl = document.getElementById('kt_modal_edit_profile');
		var errorsEl = document.getElementById('kt_modal_edit_profile_errors');
		if (!form || !config.csrfToken) return;

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var roleSelect = form.querySelector('select[name="role"]');
			if (roleSelect && config.confirmAssignPrivilegedRole) {
				var role = (roleSelect.value || '').trim();
				if (role === 'Admin' || role === 'Super Admin') {
					var msg = config.confirmAssignPrivilegedRole.replace(/:role/g, role);
					if (!confirm(msg)) return;
				}
			}
			if (errorsEl) { errorsEl.classList.add('d-none'); errorsEl.innerHTML = ''; }
			var submitBtn = form.querySelector('button[type="submit"]');
			var originalHtml = submitBtn ? submitBtn.innerHTML : '';
			if (submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = submitBtn.dataset.loadingText || config.settingsSavingMessage || ''; }

			var body = new FormData(form);
			var url = form.getAttribute('action');
			fetch(url, {
				method: 'POST',
				body: body,
				headers: {
					'X-Requested-With': 'XMLHttpRequest',
					'Accept': 'application/json',
					'X-CSRF-TOKEN': config.csrfToken
				}
			})
				.then(function (r) {
					if (r.ok) return r.json();
					return r.json().then(function (data) { throw { status: r.status, data: data }; });
				})
				.then(function (data) {
					if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = originalHtml; }
					var user = data && data.user;
					if (user) {
						var nameEl = document.getElementById('user-profile-full-name');
						if (nameEl) nameEl.textContent = user.full_name || '';
						var emailTextEl = document.getElementById('user-profile-email-text');
						if (emailTextEl) emailTextEl.textContent = user.email || '—';
						var avatarWrap = document.getElementById('user-profile-avatar-symbol');
						if (avatarWrap && avatarWrap.firstElementChild) {
							var newNode = user.avatar_url
								? (function () { var img = document.createElement('img'); img.src = user.avatar_url; img.alt = 'avatar'; return img; }())
								: (function () { var span = document.createElement('span'); span.className = 'symbol-label bg-light-primary text-primary fs-2hx fw-bold'; span.textContent = user.initials || ''; return span; }());
							avatarWrap.replaceChild(newNode, avatarWrap.firstElementChild);
						}
						// Tab Pregled – ažuriraj sva polja detalja profila
						var viewIds = ['full-name', 'email', 'address', 'city', 'zip-code', 'country', 'contact-1', 'contact-2'];
						var viewKeys = ['full_name', 'email', 'address', 'city', 'zip_code', 'country', 'contact_1', 'contact_2'];
						var dash = '—';
						for (var i = 0; i < viewIds.length; i++) {
							var el = document.getElementById('user-profile-view-' + viewIds[i]);
							if (el) el.textContent = (user[viewKeys[i]] && String(user[viewKeys[i]]).trim()) ? user[viewKeys[i]] : dash;
						}
						var websiteEl = document.getElementById('user-profile-view-website');
						if (websiteEl) {
							var w = (user.website && String(user.website).trim()) ? user.website : '';
							if (w) {
								var href = (/^https?:\/\//i.test(w)) ? w : ('https://' + w);
								websiteEl.innerHTML = '<a href="' + href.replace(/"/g, '&quot;') + '" target="_blank" rel="noopener" class="fw-bold fs-6 text-gray-800 text-hover-primary">' + String(w).replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</a>';
							} else {
								websiteEl.innerHTML = '<span class="fw-bold fs-6 text-gray-800">' + dash + '</span>';
							}
						}
						var rolesEl = document.getElementById('user-profile-view-roles');
						if (rolesEl && user.role_names !== undefined) rolesEl.textContent = user.role_names || '—';
					}
					if (modalEl && typeof bootstrap !== 'undefined') {
						var modal = bootstrap.Modal.getInstance(modalEl);
						if (modal) modal.hide();
					}
					var msg = (data && data.message) ? data.message : (config.profileSavedMessage || '');
					if (msg && typeof Swal !== 'undefined') {
						Swal.fire({
							toast: true,
							position: 'top-end',
							icon: 'success',
							title: msg,
							showConfirmButton: false,
							timer: 3000,
							timerProgressBar: true
						});
					}
					refreshActivityTimeline();
				})
				.catch(function (err) {
					if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = originalHtml; }
					var msg = (err && err.data && err.data.message) ? err.data.message : (config.errorGeneric || '');
					if (err && err.data && err.data.errors) {
						var list = [];
						for (var k in err.data.errors) { if (err.data.errors[k] && err.data.errors[k][0]) list.push(err.data.errors[k][0]); }
						if (list.length) msg = list.join('<br>');
					}
					if (errorsEl) {
						errorsEl.innerHTML = msg;
						errorsEl.classList.remove('d-none');
					} else if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: msg });
					else alert(msg);
				});
		});
	}

	/**
	 * Tab Podešavanja: forma se šalje preko AJAX-a, bez osvežavanja stranice. Success toast.
	 */
	function initSettingsForm() {
		var form = document.getElementById('form-podesavanja');
		if (!form || !config.csrfToken) return;

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var submitBtn = form.querySelector('button[type="submit"]');
			var originalText = submitBtn ? submitBtn.innerHTML : '';
			if (submitBtn) {
				submitBtn.disabled = true;
				submitBtn.innerHTML = submitBtn.dataset.loadingText || config.settingsSavingMessage || '';
			}
			var body = new FormData(form);
			var url = form.getAttribute('action');
			fetch(url, {
				method: 'POST',
				body: body,
				headers: {
					'X-Requested-With': 'XMLHttpRequest',
					'Accept': 'application/json',
					'X-CSRF-TOKEN': config.csrfToken
				}
			})
				.then(function (r) {
					if (r.ok) return r.json();
					return r.json().then(function (data) { throw { status: r.status, data: data }; });
				})
				.then(function (data) {
					if (submitBtn) {
						submitBtn.disabled = false;
						submitBtn.innerHTML = originalText;
					}
					var msg = data && data.message ? data.message : (config.settingsSavedMessage || 'Podešavanja su sačuvana.');
					if (typeof Swal !== 'undefined') {
						Swal.fire({
							toast: true,
							position: 'top-end',
							icon: 'success',
							title: msg,
							showConfirmButton: false,
							timer: 3000,
							timerProgressBar: true
						});
					}
					refreshActivityTimeline();
				})
				.catch(function (err) {
					if (submitBtn) {
						submitBtn.disabled = false;
						submitBtn.innerHTML = originalText;
					}
					var msg = config.settingsSaveError || '';
					if (err && err.data && err.data.message) msg = err.data.message;
					else if (err && err.data && err.data.errors) {
						var first = Object.keys(err.data.errors)[0];
						if (first) msg = err.data.errors[first][0];
					}
					if (typeof Swal !== 'undefined') {
						Swal.fire({ icon: 'error', title: msg });
					} else {
						alert(msg);
					}
				});
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
