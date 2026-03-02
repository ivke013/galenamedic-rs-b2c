/**
 * Admin Sidebar - WHMCS-style toggle, search, localStorage
 * Vanilla JS, compatible with Turbolinks/Livewire
 */
(function() {
	'use strict';

	var STORAGE_KEY = 'admin_sidebar_open';

	function init() {
		var sidebar = document.querySelector('.admin-sidebar');
		if (!sidebar) return;

		autoOpenActive();
		loadState();
		ensureSingleOpen();
		bindToggle();
		bindSearch();
		updateAriaExpanded();
	}

	function ensureSingleOpen() {
		var openItems = [];
		document.querySelectorAll('.admin-sidebar .menu-item.has-children.is-open').forEach(function(li) {
			openItems.push(li);
		});
		if (openItems.length > 1) {
			openItems.slice(1).forEach(function(li) { li.classList.remove('is-open'); });
		}
	}

	function getOpenItems() {
		try {
			var raw = localStorage.getItem(STORAGE_KEY);
			if (!raw) return [];
			var arr = JSON.parse(raw);
			return Array.isArray(arr) ? arr : [];
		} catch (e) {
			return [];
		}
	}

	function setOpenItems(ids) {
		try {
			localStorage.setItem(STORAGE_KEY, JSON.stringify(ids));
		} catch (e) {}
	}

	function loadState() {
		var openIds = getOpenItems();
		var opened = false;
		document.querySelectorAll('.admin-sidebar .menu-item.has-children[data-menu-id]').forEach(function(li) {
			if (opened) { li.classList.remove('is-open'); return; }
			var id = li.getAttribute('data-menu-id');
			if (id && openIds.indexOf(id) !== -1) {
				li.classList.add('is-open');
				opened = true;
			}
		});
		updateAriaExpanded();
	}

	function saveState() {
		var openIds = [];
		var first = document.querySelector('.admin-sidebar .menu-item.has-children.is-open[data-menu-id]');
		if (first) {
			var id = first.getAttribute('data-menu-id');
			if (id) openIds.push(id);
		}
		setOpenItems(openIds);
	}

	function updateAriaExpanded() {
		document.querySelectorAll('.admin-sidebar [data-role="toggle"]').forEach(function(btn) {
			var item = btn.closest('.menu-item.has-children');
			btn.setAttribute('aria-expanded', item && item.classList.contains('is-open') ? 'true' : 'false');
		});
	}

	/** Auto-open parent when child has .menu-link.is-active – samo jedan expanded */
	function autoOpenActive() {
		var openCount = 0;
		document.querySelectorAll('.admin-sidebar .menu-item.has-children').forEach(function(li) {
			var active = li.querySelector('.menu-link.is-active');
			if (active && openCount === 0) {
				li.classList.add('is-open', 'is-active');
				openCount = 1;
			} else {
				li.classList.remove('is-open');
			}
		});
		updateAriaExpanded();
	}

	function bindToggle() {
		document.querySelectorAll('.admin-sidebar [data-role="toggle"]').forEach(function(btn) {
			btn.removeEventListener('click', onToggleClick);
			btn.addEventListener('click', onToggleClick);
		});
		document.querySelectorAll('.admin-sidebar .menu-item.has-children > .menu-link[data-role="label"]').forEach(function(el) {
			el.removeEventListener('click', onParentLinkClick);
			el.addEventListener('click', onParentLinkClick);
		});
	}

	function onParentLinkClick(e) {
		if (e.target.closest('[data-role="toggle"]') || e.target.closest('.menu-toggle')) return;
		e.preventDefault();
		e.stopPropagation();
		var item = e.currentTarget.closest('.menu-item.has-children');
		if (item) {
			closeOthers(item);
			item.classList.toggle('is-open');
			saveState();
			updateAriaExpanded();
		}
	}

	function onToggleClick(e) {
		e.preventDefault();
		e.stopPropagation();
		var btn = e.currentTarget;
		var item = btn.closest('.menu-item.has-children');
		if (!item) return;
		closeOthers(item);
		item.classList.toggle('is-open');
		saveState();
		updateAriaExpanded();
	}

	function closeOthers(currentItem) {
		var menu = currentItem && currentItem.closest('.sidebar-menu');
		if (!menu) return;
		menu.querySelectorAll('.menu-item.has-children.is-open').forEach(function(li) {
			if (li !== currentItem) li.classList.remove('is-open');
		});
	}

	function bindSearch() {
		var input = document.querySelector('.admin-sidebar [data-role="search"]');
		if (!input) return;

		input.removeEventListener('input', onSearchInput);
		input.addEventListener('input', debounce(onSearchInput, 200));
		input.removeEventListener('keydown', onSearchKeydown);
		input.addEventListener('keydown', onSearchKeydown);
	}

	function onSearchKeydown(e) {
		if (e.key === 'Escape') {
			var input = document.querySelector('.admin-sidebar [data-role="search"]');
			if (input) {
				input.value = '';
				onSearchInput({ target: input });
				input.blur();
			}
		}
	}

	function onSearchInput(e) {
		var input = e.target;
		var q = (input.value || '').trim().toLowerCase();
		var menu = document.querySelector('.admin-sidebar .sidebar-menu');
		if (!menu) return;

		if (!q) {
			menu.querySelectorAll('.menu-item').forEach(function(li) {
				li.classList.remove('sb-hidden', 'sb-match');
				li.style.display = '';
			});
			menu.querySelectorAll('.menu-item.has-children').forEach(function(li) {
				li.classList.remove('sb-force-open');
			});
			return;
		}

		menu.querySelectorAll('.menu-item').forEach(function(li) {
			var titles = li.querySelectorAll('.menu-title');
			var text = Array.prototype.map.call(titles, function(n) { return (n.textContent || '').trim(); }).join(' ').toLowerCase();
			var match = text.indexOf(q) !== -1;
			var isParent = li.classList.contains('has-children');
			var submenu = li.querySelector('.sidebar-submenu');
			var childMatches = submenu ? Array.prototype.some.call(submenu.querySelectorAll('.menu-item'), function(child) {
				var ct = child.querySelectorAll('.menu-title');
				var cText = Array.prototype.map.call(ct, function(n) { return (n.textContent || '').trim(); }).join(' ').toLowerCase();
				return cText.indexOf(q) !== -1;
			}) : false;

			if (match || (isParent && childMatches)) {
				li.classList.remove('sb-hidden');
				li.classList.add('sb-match');
				li.style.display = '';
				if (isParent && childMatches) {
					li.classList.add('sb-force-open', 'is-open');
				} else {
					li.classList.remove('sb-force-open');
				}
			} else {
				li.classList.add('sb-hidden');
				li.classList.remove('sb-match', 'sb-force-open');
				li.style.display = 'none';
			}
		});
		updateAriaExpanded();
	}

	function debounce(fn, ms) {
		var t;
		return function() {
			var args = arguments;
			clearTimeout(t);
			t = setTimeout(function() { fn.apply(null, args); }, ms);
		};
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}

	if (typeof window.Turbolinks !== 'undefined') {
		document.addEventListener('turbolinks:load', init);
	}
	if (typeof window.Livewire !== 'undefined') {
		document.addEventListener('livewire:load', init);
	}
})();
