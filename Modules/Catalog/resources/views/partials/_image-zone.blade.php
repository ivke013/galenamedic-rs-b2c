{{--
    Reusable single-image upload/select zone.
    Usage: @include('catalog::partials._image-zone', [
        'zoneId' => 'category-image-zone',
        'inputId' => 'category-image-input',
        'previewId' => 'image-preview',
        'placeholderId' => 'image-upload-placeholder',
        'removeBtnId' => 'btn-remove-image',
        'selectGalleryBtnId' => 'btn-image-select-gallery',
        'mediaIdInputName' => 'image_media_id',
        'mediaIdInputId' => 'image-media-id',
        'removeInputId' => 'remove-image',
        'hasImage' => false,
        'imageUrl' => '',
    ])
    Page JS must wire up: zone click -> input click, input change -> upload, gallery button -> MediaPicker.
--}}
@php
    $zoneId = $zoneId ?? 'image-zone';
    $inputId = $inputId ?? 'image-input';
    $previewId = $previewId ?? 'image-preview';
    $placeholderId = $placeholderId ?? 'image-upload-placeholder';
    $removeBtnId = $removeBtnId ?? 'btn-remove-image';
    $selectGalleryBtnId = $selectGalleryBtnId ?? 'btn-image-select-gallery';
    $mediaIdInputName = $mediaIdInputName ?? 'image_media_id';
    $mediaIdInputId = $mediaIdInputId ?? 'image-media-id';
    $removeInputId = $removeInputId ?? 'remove_image';
    $hasImage = $hasImage ?? false;
    $imageUrl = $imageUrl ?? '';
@endphp
<input type="hidden" name="{{ $mediaIdInputName }}" id="{{ $mediaIdInputId }}" value="">
<input type="hidden" name="{{ $removeInputId }}" id="{{ $removeInputId }}" value="0">
<div class="d-flex gap-3 align-items-start flex-wrap">
    <div id="{{ $zoneId }}" class="position-relative" style="width: 125px; height: 125px; border: 2px dashed var(--bs-gray-400); border-radius: 8px; overflow: hidden; cursor: pointer; transition: border-color 0.2s;">
        <div id="{{ $previewId }}" class="w-100 h-100 bg-light d-flex align-items-center justify-content-center" style="background-size: cover; background-position: center; background-repeat: no-repeat; @if($imageUrl) background-image: url('{{ $imageUrl }}'); @endif"></div>
        <div id="{{ $placeholderId }}" class="position-absolute inset-0 d-flex flex-column align-items-center justify-content-center text-gray-500 p-1 text-center {{ $hasImage ? 'd-none' : '' }}">
            <i class="ki-duotone ki-picture fs-2x mb-1"><span class="path1"></span><span class="path2"></span></i>
            <small>{{ $placeholderText ?? __('catalog::catalog.image_upload_click') }}</small>
        </div>
        <input type="file" id="{{ $inputId }}" accept=".png,.jpg,.jpeg,.webp" class="d-none">
    </div>
    <div class="d-flex flex-column gap-1">
        @if($selectGalleryBtnId ?? false)
            <button type="button" class="btn btn-sm btn-light-primary" id="{{ $selectGalleryBtnId }}">
                <i class="ki-duotone ki-picture fs-5 me-1"><span class="path1"></span><span class="path2"></span></i>
                {{ __('catalog::catalog.select_from_gallery') }}
            </button>
        @endif
        <button type="button" class="btn btn-sm btn-light-danger {{ $hasImage ? '' : 'd-none' }}" id="{{ $removeBtnId }}">
            <i class="ki-duotone ki-trash fs-5 me-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
            {{ __('media::media.delete') }}
        </button>
    </div>
</div>
