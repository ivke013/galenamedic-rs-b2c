{{-- Media Picker - unified component: styles, modal, script. Use @include('media::partials.picker') --}}
@push('vendor-styles')
<link href="{{ asset('admin-default/assets/plugins/custom/jstree/jstree.bundle.css') }}" rel="stylesheet" type="text/css" />
@endpush
@push('vendor-scripts')
<script src="{{ asset('admin-default/assets/plugins/custom/jstree/jstree.bundle.js') }}"></script>
@endpush
@include('media::partials.picker-styles')
@include('media::partials.picker-modal')
@include('media::partials.picker-script')
