@extends('layouts.app')

@section('title', __('catalog::catalog.my_downloads', [], 'My Downloads'))

@section('content')
<div class="container mx-auto px-4 py-8 max-w-4xl">
    <h1 class="text-2xl font-bold text-gray-900 mb-6">{{ __('catalog::catalog.my_downloads', [], 'Moja preuzimanja') }}</h1>

    @if($downloads->isEmpty())
        <p class="text-gray-600">{{ __('catalog::catalog.my_downloads_empty', [], 'Nemate dostupnih preuzimanja. Preuzimanja postaju dostupna nakon uspešne kupovine digitalnih proizvoda.') }}</p>
    @else
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <ul class="divide-y divide-gray-100">
                @foreach($downloads as $d)
                    @php
                        $link = $d->productDownloadableLink;
                        $product = $link->product ?? null;
                        $order = $d->order;
                        $label = $link->getDisplayLabel();
                        $downloadUrl = route('download.token', ['token' => $d->token]);
                    @endphp
                    <li class="px-6 py-4 flex flex-wrap items-center justify-between gap-4 hover:bg-gray-50/50">
                        <div>
                            <p class="font-semibold text-gray-900">{{ $order->order_number ?? '#' . $order->id }}</p>
                            <p class="text-sm text-gray-600">{{ $product ? $product->getName() : '' }} — {{ $label }}</p>
                            @if($d->expires_at)
                                <p class="text-xs text-gray-500 mt-1">{{ __('catalog::catalog.download_expires', [], 'Ističe') }}: {{ $d->expires_at->format('d.m.Y') }}</p>
                            @endif
                        </div>
                        <a href="{{ $downloadUrl }}" class="inline-flex items-center px-4 py-2 bg-teal-500 text-white text-sm font-semibold rounded-xl hover:bg-teal-600 transition-colors" target="_blank" rel="noopener">
                            {{ __('catalog::catalog.download', [], 'Preuzmi') }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
@endsection
