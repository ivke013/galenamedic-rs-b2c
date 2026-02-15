<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function() {
    document.addEventListener('DOMContentLoaded', function() {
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
    });
})();
</script>