{{--
    Reusable page actions bar (Back, Save, optional Save dropdown).
    Usage: @include('catalog::partials._page-actions-bar', [
        'backUrl' => route('catalog.categories.index'),
        'formId' => 'main-form',
        'isEdit' => false,
        'saveLabel' => __('catalog::catalog.save'),
        'saveSplitItems' => [
            ['id' => 'save_and_new', 'label' => 'Save & New', 'action' => 'ProductForm.saveAndNew()'],
            ['id' => 'save_and_duplicate', 'label' => 'Save & Duplicate', 'action' => 'ProductForm.saveAndDuplicate()'],
            ['id' => 'save_and_close', 'label' => 'Save & Close', 'action' => 'ProductForm.saveAndClose()'],
        ],
    ])
--}}
@php
    $backUrl = $backUrl ?? '#';
    $formId = $formId ?? 'main-form';
    $isEdit = $isEdit ?? false;
    $saveLabel = $saveLabel ?? __('catalog::catalog.save');
    $saveSplitItems = $saveSplitItems ?? [];
@endphp
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <button type="button" class="action-back" onclick="window.location.href='{{ $backUrl }}'">
                <span>{{ __('admin.back') ?? 'Back' }}</span>
            </button>
            @if(!empty($isEdit))
                <button type="submit" form="{{ $formId }}" class="action-default primary">
                    <span>{{ $saveLabel }}</span>
                </button>
            @elseif(!empty($saveSplitItems))
                <div class="actions-split save primary">
                    <button type="submit" form="{{ $formId }}" class="action-default primary">
                        <span>{{ $saveLabel }}</span>
                    </button>
                    <button type="button" class="action-toggle primary" onclick="this.closest('.actions-split').classList.toggle('show')"></button>
                    <ul class="dropdown-menu">
                        @foreach($saveSplitItems as $item)
                            <li>
                                <span class="item" id="{{ $item['id'] ?? '' }}" onclick="try { {{ $item['action'] ?? '' }} } catch(e) { var f=document.getElementById('{{ $formId }}'); if(f) f.submit(); } this.closest('.actions-split').classList.remove('show');">
                                    {{ $item['label'] ?? 'Save' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @else
                <button type="submit" form="{{ $formId }}" class="action-default primary">
                    <span>{{ $saveLabel }}</span>
                </button>
            @endif
        </div>
    </div>
</div>
