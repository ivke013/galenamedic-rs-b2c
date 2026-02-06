@extends('layouts.app')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('usermanager::usermanager.view_activity'),
    'breadcrumbs' => [
        ['label' => __('admin.user_management'), 'url' => route('admin.users.index')],
        ['label' => __('usermanager::usermanager.users_list'), 'url' => route('admin.users.index')],
        ['label' => $user->full_name, 'url' => route('admin.users.show', $user)],
        ['label' => __('usermanager::usermanager.view_activity'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h2 class="fw-bold mb-0">{{ __('usermanager::usermanager.view_activity') }}: {{ $user->full_name }}</h2>
        </div>
        <div class="card-toolbar">
            <a href="{{ route('admin.users.show', $user) }}" class="btn btn-light-primary">{{ __('usermanager::usermanager.view_user') }}</a>
        </div>
    </div>
    <div class="card-body py-4">
        @if($activities->isEmpty())
            <p class="text-muted mb-0">{{ __('usermanager::usermanager.no_activity') }}</p>
        @else
            <div class="table-responsive">
                <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                    <thead>
                        <tr class="fw-bold text-muted">
                            <th class="min-w-150px">{{ __('usermanager::usermanager.activity_description') }}</th>
                            <th class="min-w-120px">{{ __('usermanager::usermanager.activity_subject') }}</th>
                            <th class="min-w-100px">{{ __('usermanager::usermanager.created_at') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activities as $activity)
                        <tr>
                            <td>
                                <span class="text-gray-800 fw-semibold">{{ $activity->description }}</span>
                                @if($activity->properties?->isNotEmpty())
                                    <span class="text-muted fs-7 d-block mt-1">{{ $activity->properties->toJson() }}</span>
                                @endif
                            </td>
                            <td>
                                @if($activity->subject_type)
                                    <span class="text-gray-600">{{ class_basename($activity->subject_type) }} #{{ $activity->subject_id }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="text-gray-600">{{ $activity->created_at?->format('d.m.Y H:i') }}</span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-4">
                {{ $activities->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
