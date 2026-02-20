{{--
  Admin form page actions bar (Back, Save, Save & New)
  Variables:
    - backUrl: URL for Back button
    - formId: ID of the form to submit (e.g. 'brand-form')
    - isEdit: boolean - if true, single Save button; if false, Save + dropdown (Save & New, etc.)
    - saveLabel: Label for Save button (default: 'Save')
--}}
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
                        <li><span class="item" onclick="document.getElementById('{{ $formId ?? 'main-form' }}').submit(); this.closest('.actions-split').classList.remove('show');">{{ __('catalog::catalog.save_and_new') ?? 'Save & New' }}</span></li>
                    </ul>
                </div>
            @endif
        </div>
    </div>
</div>
