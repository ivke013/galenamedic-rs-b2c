<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function() {
    document.addEventListener('DOMContentLoaded', function() {
        // Menu toggle functionality
        var menuWrapper = document.getElementById('menu-wrapper');
        var menuToggle = document.getElementById('menu-toggle');
        var mainContent = document.querySelector('.main-content');
        
        // Proveri localStorage za stanje - default je collapsed (samo ikone)
        var isExpanded = localStorage.getItem('menu-expanded') === 'true';
        if (isExpanded && menuWrapper && mainContent) {
            menuWrapper.classList.add('expanded');
            mainContent.classList.add('expanded');
        }
        
        if (menuToggle && menuWrapper && mainContent) {
            menuToggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                menuWrapper.classList.toggle('expanded');
                
                if (menuWrapper.classList.contains('expanded')) {
                    mainContent.classList.add('expanded');
                    localStorage.setItem('menu-expanded', 'true');
                } else {
                    mainContent.classList.remove('expanded');
                    localStorage.setItem('menu-expanded', 'false');
                }
            });
        }

        var triggers = document.querySelectorAll('.admin-menu-trigger');
        var submenus = document.querySelectorAll('.admin__menu .submenu');
        var closeBtns = document.querySelectorAll('[data-role="close-submenu"]');

        function closeAll() {
            submenus.forEach(function(s) { s.classList.remove('show'); });
            triggers.forEach(function(t) { t.setAttribute('aria-expanded', 'false'); });
        }

        triggers.forEach(function(trigger) {
            trigger.addEventListener('click', function(e) {
                e.preventDefault();
                var targetId = this.getAttribute('data-submenu');
                var target = document.getElementById(targetId);
                if (!target) return;
                if (target.classList.contains('show')) {
                    closeAll();
                } else {
                    closeAll();
                    target.classList.add('show');
                    this.setAttribute('aria-expanded', 'true');
                }
            });
        });

        closeBtns.forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                var submenu = this.closest('.submenu');
                if (submenu) submenu.classList.remove('show');
                var trigger = document.querySelector('[data-submenu="' + submenu.id + '"]');
                if (trigger) trigger.setAttribute('aria-expanded', 'false');
            });
        });

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.menu-wrapper') && !e.target.closest('.admin__menu .submenu')) {
                closeAll();
            }
        });

        // Osluškuj promene na body atributu za aside-minimize
        var observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'attributes' && mutation.attributeName === 'data-kt-aside-minimize') {
                    var body = document.body;
                    var isMinimized = body.getAttribute('data-kt-aside-minimize') === 'on';
                    
                    if (isMinimized && menuWrapper) {
                        // Kada je minimized, forsiraj collapsed stanje
                        menuWrapper.classList.remove('expanded');
                        if (mainContent) {
                            mainContent.classList.remove('expanded');
                        }
                    }
                }
            });
        });

        // Počni da osluškuješ promene na body elementu
        if (document.body) {
            observer.observe(document.body, {
                attributes: true,
                attributeFilter: ['data-kt-aside-minimize']
            });
        }
    });
})();
</script>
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