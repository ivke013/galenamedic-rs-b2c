{{-- Admin index page actions bar (Add, Export, Reset) - base fallback --}}
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-left"></div>
        <div class="page-actions-buttons">
            @if(!empty($exportBase ?? null))
            <div class="actions-split">
                <button type="button" class="action-secondary" onclick="this.closest('.actions-split').classList.toggle('show')">
                    <span>{{ __('catalog::catalog.export') ?? 'Export' }}</span>
                </button>
                <button type="button" class="action-toggle" style="background:#514943;border-color:#514943;color:#fff;border-left:1px solid rgba(255,255,255,0.2);" onclick="this.closest('.actions-split').classList.toggle('show')"></button>
                <ul class="dropdown-menu">
                    @foreach($exportFormats ?? ['excel','csv','json'] as $fmt)
                    <li>
                        <a href="{{ $exportBase . '?' . http_build_query(array_merge($exportParams ?? [], ['format' => $fmt])) }}" class="item">
                            {{ __('catalog::catalog.export_' . $fmt) ?? ucfirst($fmt) }}</a>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif
            <a href="{{ $addUrl ?? '#' }}" class="action-default primary">
                <span>{{ $addLabel ?? __('admin.add') }}</span>
            </a>
            @if(!empty($indexUrl ?? null) && ($showReset ?? true))
            <a href="{{ $indexUrl }}" class="action-secondary">
                <span>{{ __('catalog::catalog.reset') ?? 'Reset' }}</span>
            </a>
            @endif
        </div>
    </div>
</div>
