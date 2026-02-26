@extends('layouts.app')

@section('page-title', __('catalog::catalog.product_questions'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('catalog::catalog.product_questions'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.product_questions'), 'url' => null],
    ],
])
@endsection

@section('content')
@php
    $filters = $filters ?? [];
@endphp

{{-- Filters --}}
<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row">
        <form method="GET" action="{{ route('catalog.questions.index') }}" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.product') }}</label>
                <input type="number" name="product_id" class="admin__control-text" value="{{ $filters['product_id'] ?? '' }}" placeholder="ID" min="1">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.websites') }}</label>
                <select name="store_id" class="admin__control-select">
                    <option value="">{{ __('catalog::catalog.all') }}</option>
                    @foreach($stores ?? [] as $s)
                        <option value="{{ $s->id }}" {{ (string)($filters['store_id'] ?? '') === (string)$s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.status') }}</label>
                <select name="status" class="admin__control-select">
                    <option value="all" {{ ($filters['status'] ?? 'all') === 'all' ? 'selected' : '' }}>{{ __('catalog::catalog.all') }}</option>
                    <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>{{ __('catalog::catalog.qa_pending') }}</option>
                    <option value="approved" {{ ($filters['status'] ?? '') === 'approved' ? 'selected' : '' }}>{{ __('catalog::catalog.qa_approved') }}</option>
                    <option value="answered" {{ ($filters['status'] ?? '') === 'answered' ? 'selected' : '' }}>{{ __('catalog::catalog.qa_answered') }}</option>
                    <option value="hidden" {{ ($filters['status'] ?? '') === 'hidden' ? 'selected' : '' }}>{{ __('catalog::catalog.qa_hidden') }}</option>
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.qa_date_from') }}</label>
                <input type="date" name="date_from" class="admin__control-text" value="{{ $filters['date_from'] ?? '' }}">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.qa_date_to') }}</label>
                <input type="date" name="date_to" class="admin__control-text" value="{{ $filters['date_to'] ?? '' }}">
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 8rem;">
                <label class="admin__form-field-label">{{ __('catalog::catalog.per_page') }}</label>
                <select name="per_page" class="admin__control-select">
                    @foreach([10, 15, 25, 50] as $n)
                        <option value="{{ $n }}" {{ ($filters['per_page'] ?? 15) == $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <button type="submit" class="action-secondary">{{ __('catalog::catalog.filter') }}</button>
            </div>
        </form>
        <div class="admin__control-support-text">
            {{ $questions->total() }} {{ __('catalog::catalog.records_found') }}
        </div>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th>{{ __('catalog::catalog.qa_question') }}</th>
                    <th>{{ __('catalog::catalog.product') }}</th>
                    <th>{{ __('catalog::catalog.websites') }}</th>
                    <th>{{ __('catalog::catalog.status') }}</th>
                    <th>{{ __('catalog::catalog.qa_asked_on') }}</th>
                    <th class="admin__data-grid-actions-cell">{{ __('catalog::catalog.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($questions as $q)
                <tr>
                    <td>
                        <span title="{{ Str::limit(strip_tags($q->question_text), 200) }}">{{ Str::limit(strip_tags($q->question_text), 80) }}</span>
                        @if($q->is_featured)
                            <span class="badge bg-warning text-dark ms-1">{{ __('catalog::catalog.qa_featured') }}</span>
                        @endif
                    </td>
                    <td>
                        @if($q->product)
                            <a href="{{ route('catalog.products.edit', $q->product) }}">{{ $q->product->getName() ?? '#' . $q->product_id }}</a>
                        @else
                            #{{ $q->product_id }}
                        @endif
                    </td>
                    <td>{{ $q->store->name ?? $q->store_id }}</td>
                    <td>
                        @switch($q->status)
                            @case('pending') <span class="badge bg-secondary" title="{{ __('catalog::catalog.qa_pending_help') }}">{{ __('catalog::catalog.qa_pending') }}</span> @break
                            @case('approved') <span class="badge bg-info" title="{{ __('catalog::catalog.qa_approved_help') }}">{{ __('catalog::catalog.qa_approved') }}</span> @break
                            @case('answered') <span class="badge bg-success" title="{{ __('catalog::catalog.qa_answered_help') }}">{{ __('catalog::catalog.qa_answered') }}</span> @break
                            @case('hidden') <span class="badge bg-dark">{{ __('catalog::catalog.qa_hidden') }}</span> @break
                            @default {{ $q->status }}
                        @endswitch
                    </td>
                    <td>{{ $q->created_at?->format('d.m.Y H:i') }}</td>
                    <td class="admin__data-grid-actions-cell">
                        <div class="d-flex flex-wrap gap-1">
                            @if($q->status !== 'hidden')
                            <button type="button" class="btn btn-sm btn-light-primary" data-bs-toggle="modal" data-bs-target="#answerModal" data-question-id="{{ $q->id }}" data-question-text="{{ e(Str::limit(strip_tags($q->question_text), 200)) }}" data-answer-text="{{ e($q->answer_text ?? '') }}" data-status="{{ $q->status }}">
                                {{ __('catalog::catalog.qa_answer_question') }}
                            </button>
                            @endif
                            @if($q->status !== 'hidden')
                            <form action="{{ route('catalog.questions.hide', $q) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('catalog::catalog.qa_hide_confirm') }}');">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-light-danger">{{ __('catalog::catalog.qa_hide_question') }}</button>
                            </form>
                            @endif
                            <form action="{{ route('catalog.questions.featured', $q) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-light-warning">{{ $q->is_featured ? __('catalog::catalog.qa_unmark_featured') : __('catalog::catalog.qa_mark_featured') }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 3rem; color: #666;">{{ __('admin.search_no_results') }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($questions->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ $questions->firstItem() ?? 0 }} {{ __('catalog::catalog.of') }} {{ $questions->total() }}</span>
        <div class="admin__data-grid-pager">
            @if($questions->onFirstPage())
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            @else
                <a href="{{ $questions->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <span class="admin__control-support-text">{{ $questions->currentPage() }} / {{ $questions->lastPage() }}</span>
            @if($questions->hasMorePages())
                <a href="{{ $questions->nextPageUrl() }}" class="action-next">Next</a>
            @else
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            @endif
        </div>
    </div>
</div>
@endif

{{-- Answer modal --}}
<div class="modal fade" id="answerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="answerForm" method="POST" action="">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('catalog::catalog.qa_answer_question') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small" id="modalQuestionText"></p>
                    <div class="mb-0">
                        <label for="answer_text" class="form-label">{{ __('catalog::catalog.qa_answer_text') }}</label>
                        <textarea name="answer_text" id="answer_text" class="form-control" rows="5" required></textarea>
                    </div>
                    <input type="hidden" name="status" value="answered">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('catalog::catalog.cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('catalog::catalog.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var modal = document.getElementById('answerModal');
    if (modal) {
        modal.addEventListener('show.bs.modal', function(e) {
            var btn = e.relatedTarget;
            var id = btn.getAttribute('data-question-id');
            var qText = btn.getAttribute('data-question-text') || '';
            var aText = btn.getAttribute('data-answer-text') || '';
            var form = document.getElementById('answerForm');
            form.action = '{{ url("admin/catalog/questions") }}/' + id + '/answer';
            document.getElementById('modalQuestionText').textContent = qText;
            document.getElementById('answer_text').value = aText;
        });
    }
});
</script>
@endpush
@endsection
