/**
 * UserProfile Overview – stranica pregleda profila (admin)
 *
 * Ovaj fajl obavlja:
 * 1. Otvaranje taba Podešavanja ako je u URL-u hash #tab-podesavanja (npr. posle redirect-a)
 * 2. Prikaz success poruke kao SweetAlert2 toast (gore desno) ako postoji flash poruka
 * 3. Light/Dark izbor teme u Podešavanjima: postavlja localStorage i data-bs-theme, šalje promenu na backend za activity log
 *
 * Konfiguracija: window.UserProfileOverview (postavlja se iz Blade-a)
 *   - themeUpdateUrl: URL za POST kada korisnik promeni temu (activity log)
 *   - csrfToken: CSRF token za zahteve
 *   - successMessage: opciono – tekst za toast (npr. "Podešavanja notifikacija su sačuvana.")
 */

(function () {
	'use strict';

	var config = window.UserProfileOverview || {};

	function init() {
		openPodesavanjaTabFromHash();
		showSuccessToast();
		initThemeButtons();
	}

	/**
	 * Ako je u URL-u #tab-podesavanja, aktivira taj tab (Bootstrap Tab).
	 * Koristi se posle redirect-a sa "Sačuvaj" u Podešavanjima da korisnik ostane na tom tabu.
	 */
	function openPodesavanjaTabFromHash() {
		var hash = window.location.hash;
		if (hash && hash === '#tab-podesavanja') {
			var tabEl = document.querySelector('a[href="' + hash + '"]');
			if (tabEl && typeof bootstrap !== 'undefined') {
				var tab = new bootstrap.Tab(tabEl);
				tab.show();
			}
		}
	}

	/**
	 * Prikazuje flash success poruku kao SweetAlert2 toast (gore desno, 3 s).
	 * Poziva se samo ako je config.successMessage postavljen (Blade ga prosleđuje iz session('success')).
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

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
