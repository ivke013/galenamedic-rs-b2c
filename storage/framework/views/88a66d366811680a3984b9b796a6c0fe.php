<?php
    $statusKey = session('status');
    $statusLabels = [
        'profile-updated' => __('Saved.'),
        'verification-link-sent' => __('customer::customer.verification_sent'),
        'search-history-cleared' => __('storefront::storefront.search_history_cleared'),
    ];
    $statusText = $statusKey ? ($statusLabels[$statusKey] ?? $statusKey) : '';
?>
<div id="session-flash-container" class="flex flex-col gap-3 max-w-[min(calc(100vw-2rem),380px)] pointer-events-none" style="position:fixed;top:1rem;right:1rem;left:auto;z-index:99999;" aria-live="polite" aria-atomic="true" data-session-status="<?php echo e(session('status')); ?>">
    <?php if(session('status')): ?>
    <div class="session-flash-toast session-flash-success flex items-center gap-3 rounded-2xl border-2 px-5 py-4 text-base font-semibold shadow-sm pointer-events-auto" style="border-color: #059669; background-color: #ecfdf5; color: #047857;" data-autohide="5">
        <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full text-white" style="background-color: #059669;">
            <i class="hgi hgi-stroke hgi-tick-02 text-xl"></i>
        </span>
        <span class="session-flash-message flex-1"><?php echo e($statusText); ?></span>
        <button type="button" class="session-flash-close flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full border-0 bg-transparent text-gray-500 hover:bg-gray-200 hover:text-gray-700 transition-colors cursor-pointer" aria-label="<?php echo e(__('Close')); ?>">
            <i class="hgi hgi-stroke hgi-multiplication-sign text-xl"></i>
        </button>
    </div>
    <?php endif; ?>
    <?php if(session('error')): ?>
    <div class="session-flash-toast session-flash-error flex items-center gap-3 rounded-2xl border-2 px-5 py-4 text-base font-semibold shadow-sm pointer-events-auto" style="border-color: #dc2626; background-color: #fef2f2; color: #b91c1c;" data-autohide="5">
        <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full text-white" style="background-color: #dc2626;">
            <i class="hgi hgi-stroke hgi-cancel-01 text-xl"></i>
        </span>
        <span class="session-flash-message flex-1"><?php echo e(session('error')); ?></span>
        <button type="button" class="session-flash-close flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full border-0 bg-transparent text-gray-500 hover:bg-gray-200 hover:text-gray-700 transition-colors cursor-pointer" aria-label="<?php echo e(__('Close')); ?>">
            <i class="hgi hgi-stroke hgi-multiplication-sign text-xl"></i>
        </button>
    </div>
    <?php endif; ?>
</div>
<script>
(function() {
    var container = document.getElementById('session-flash-container');
    if (container && container.getAttribute('data-session-status') === 'search-history-cleared') {
        try { sessionStorage.removeItem('guest_recent_searches'); } catch (e) {}
    }
    if (!container) return;
    function setupToast(el) {
        if (!el || !el.parentNode) return;
        var sec = parseInt(el.getAttribute('data-autohide'), 10) || 5;
        var t = setTimeout(function() {
            removeToast(el);
        }, sec * 1000);
        var closeBtn = el.querySelector('.session-flash-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function() {
                clearTimeout(t);
                removeToast(el);
            });
        }
    }
    function removeToast(el) {
        if (!el || !el.parentNode) return;
        el.style.opacity = '0';
        el.style.transform = 'translateX(100%)';
        el.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
        setTimeout(function() {
            if (el.parentNode) el.parentNode.removeChild(el);
        }, 260);
    }
    [].slice.call(container.querySelectorAll('.session-flash-toast')).forEach(setupToast);
    var stored = null;
    try { stored = sessionStorage.getItem('login_success_message'); } catch (e) {}
    if (stored) {
        try { sessionStorage.removeItem('login_success_message'); } catch (e) {}
        var div = document.createElement('div');
        div.className = 'session-flash-toast session-flash-success flex items-center gap-3 rounded-2xl border-2 px-5 py-4 text-base font-semibold shadow-sm pointer-events-auto';
        div.style.borderColor = '#059669';
        div.style.backgroundColor = '#ecfdf5';
        div.style.color = '#047857';
        div.setAttribute('data-autohide', '5');
        var msg = (stored + '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        div.innerHTML = '<span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full text-white" style="background-color: #059669;"><i class="hgi hgi-stroke hgi-tick-02 text-xl"></i></span>' +
            '<span class="session-flash-message flex-1">' + msg + '</span>' +
            '<button type="button" class="session-flash-close flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full border-0 bg-transparent text-gray-500 hover:bg-gray-200 hover:text-gray-700 transition-colors cursor-pointer" aria-label="Close"><i class="hgi hgi-stroke hgi-multiplication-sign text-xl"></i></button>';
        container.appendChild(div);
        setupToast(div);
    }
})();
</script>
<?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/partials/session-flash-toast.blade.php ENDPATH**/ ?>