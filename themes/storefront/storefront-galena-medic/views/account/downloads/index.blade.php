@extends('account.layout')

@section('breadcrumb_current', __('storefront::storefront.account_downloads'))

@section('account_content')
<div class="space-y-6">
    <h3 class="mb-6 font-bold font-urbanist text-light-primary-text text-2xl lg:text-[32px]">{{ __('storefront::storefront.my_downloads') }}</h3>

    @if($downloads->isEmpty())
        <p class="text-gray-600">{{ __('storefront::storefront.my_downloads_empty') }}</p>
    @else
        <div class="border border-gray-300 rounded-2xl overflow-hidden">
            <ul class="divide-y divide-gray-200">
                @foreach($downloads as $d)
                    @php
                        $link = $d->productDownloadableLink;
                        $product = $link->product ?? null;
                        $order = $d->order;
                        $label = $link->getDisplayLabel();
                        $downloadUrl = route('download.token', ['token' => $d->token]);
                    @endphp
                    <li class="px-6 py-4 flex flex-wrap items-center justify-between gap-4 hover:bg-gray-50/50 transition-colors">
                        <div>
                            <p class="font-semibold text-light-primary-text">{{ $order->order_number ?? '#' . $order->id }}</p>
                            <p class="text-sm text-gray-600">{{ $product ? $product->getName() : '' }} — {{ $label }}</p>
                            @if($d->expires_at)
                                <p class="text-xs text-gray-500 mt-1">{{ __('storefront::storefront.download_expires') }}: {{ $d->expires_at->format('d.m.Y') }}</p>
                            @endif
                        </div>
                        <a href="{{ $downloadUrl }}" class="btn btn-primary text-sm py-2 px-4" target="_blank" rel="noopener">
                            {{ __('storefront::storefront.download') }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
@endsection
