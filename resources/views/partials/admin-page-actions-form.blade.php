{{-- Admin form page actions bar (Back, Save, Save & New) - base fallback --}}
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <button type="button" class="action scalable back" onclick="window.location.href='{{ $backUrl ?? '#' }}'">
                <span>{{ __('admin.back') ?? 'Back' }}</span>
            </button>
            @if(!empty($isEdit) && $isEdit)
                <button type="submit" form="{{ $formId ?? 'main-form' }}" class="action scalable primary">
                    <span>{{ $saveLabel ?? __('catalog::catalog.save') ?? 'Save' }}</span>
                </button>
            @else
                <div class="actions-split save primary">
                    <button type="submit" form="{{ $formId ?? 'main-form' }}" class="action-default primary">
                        <span>{{ $saveLabel ?? __('catalog::catalog.save') ?? 'Save' }}</span>
                    </button>
                    <button type="button" class="action-toggle primary" onclick="this.closest('.actions-split').classList.toggle('show')"></button>
                    <ul class="dropdown-menu">
                        <li><span class="item" onclick="var f=document.getElementById('{{ $formId ?? 'main-form' }}'); if(f){ f.submit(); } this.closest('.actions-split').classList.remove('show');">{{ __('catalog::catalog.save_and_new') ?? 'Save & New' }}</span></li>
                    </ul>
                </div>
            @endif
        </div>
    </div>
</div>
