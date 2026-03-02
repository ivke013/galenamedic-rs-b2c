{{-- Centralized session alerts - square corners, icons, auto-dismiss --}}
@php $showSuccess = session('success') && !(request()->routeIs('admin.settings.sitemap*') && session('sitemap_url')); @endphp
@if($showSuccess || session('error') || session('info') || (isset($errors) && $errors->any()))
<div id="admin-session-alerts" class="admin-session-alerts mb-3">
    @if($showSuccess)
    <div class="admin-alert admin-alert--success" role="alert" data-auto-dismiss>
        <i class="ki-duotone ki-check-circle fs-2 flex-shrink-0">
            <span class="path1"></span>
            <span class="path2"></span>
        </i>
        <span class="admin-alert__message">{{ session('success') }}</span>
        <button type="button" class="admin-alert__close" aria-label="Close">
            <i class="ki-duotone ki-cross fs-4"><span class="path1"></span><span class="path2"></span></i>
        </button>
    </div>
    @endif
    @if(session('error'))
    <div class="admin-alert admin-alert--error" role="alert" data-auto-dismiss>
        <i class="ki-duotone ki-cross-circle fs-2 flex-shrink-0">
            <span class="path1"></span>
            <span class="path2"></span>
        </i>
        <span class="admin-alert__message">{{ session('error') }}</span>
        <button type="button" class="admin-alert__close" aria-label="Close">
            <i class="ki-duotone ki-cross fs-4"><span class="path1"></span><span class="path2"></span></i>
        </button>
    </div>
    @endif
    @if(session('info'))
    <div class="admin-alert admin-alert--info" role="alert" data-auto-dismiss>
        <i class="ki-duotone ki-information-5 fs-2 flex-shrink-0">
            <span class="path1"></span>
            <span class="path2"></span>
        </i>
        <span class="admin-alert__message">{{ session('info') }}</span>
        <button type="button" class="admin-alert__close" aria-label="Close">
            <i class="ki-duotone ki-cross fs-4"><span class="path1"></span><span class="path2"></span></i>
        </button>
    </div>
    @endif
    @if(isset($errors) && $errors->any())
    <div class="admin-alert admin-alert--error" role="alert" data-auto-dismiss>
        <i class="ki-duotone ki-cross-circle fs-2 flex-shrink-0">
            <span class="path1"></span>
            <span class="path2"></span>
        </i>
        <span class="admin-alert__message">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </span>
        <button type="button" class="admin-alert__close" aria-label="Close">
            <i class="ki-duotone ki-cross fs-4"><span class="path1"></span><span class="path2"></span></i>
        </button>
    </div>
    @endif
</div>
@endif
