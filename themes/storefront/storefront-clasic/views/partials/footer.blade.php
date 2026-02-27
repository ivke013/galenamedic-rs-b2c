@php
    $store = function_exists('currentStore') ? currentStore() : null;
@endphp
<footer class="bg-gray-900 text-gray-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 lg:gap-12">
            {{-- Brand --}}
            <div class="lg:col-span-1">
                <a href="{{ url('/') }}" class="inline-block mb-4">
                    <span class="text-2xl font-bold"><span class="text-white">Galena</span><span class="text-teal-400">Medic</span></span>
                </a>
                <p class="text-sm text-gray-400 leading-relaxed">
                    {{ __('catalog::catalog.footer_tagline', [], 'Quality medical and health products for you and your family.') }}
                </p>
            </div>

            {{-- Quick Links --}}
            <div>
                <h4 class="text-white font-semibold mb-4">{{ __('catalog::catalog.quick_links', [], 'Quick Links') }}</h4>
                <ul class="space-y-3">
                    <li><a href="{{ url('/') }}" class="text-gray-400 hover:text-teal-400 transition-colors text-sm">{{ __('catalog::catalog.home', [], 'Home') }}</a></li>
                    <li><a href="{{ url('/brendovi') }}" class="text-gray-400 hover:text-teal-400 transition-colors text-sm">{{ __('catalog::catalog.brands') }}</a></li>
                    <li><a href="{{ route('login') }}" class="text-gray-400 hover:text-teal-400 transition-colors text-sm">{{ __('storefront::storefront.login') }}</a></li>
                    <li><a href="{{ route('register') }}" class="text-gray-400 hover:text-teal-400 transition-colors text-sm">{{ __('storefront::storefront.register') }}</a></li>
                </ul>
            </div>

            {{-- Services --}}
            <div>
                <h4 class="text-white font-semibold mb-4">{{ __('catalog::catalog.our_services', [], 'Our Services') }}</h4>
                <ul class="space-y-3">
                    <li class="flex items-center gap-2 text-gray-400 text-sm">
                        <svg class="w-4 h-4 text-teal-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        {{ __('catalog::catalog.service_quality', [], 'Quality products') }}
                    </li>
                    <li class="flex items-center gap-2 text-gray-400 text-sm">
                        <svg class="w-4 h-4 text-teal-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        {{ __('catalog::catalog.service_delivery', [], 'Fast delivery') }}
                    </li>
                    <li class="flex items-center gap-2 text-gray-400 text-sm">
                        <svg class="w-4 h-4 text-teal-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        {{ __('catalog::catalog.service_support', [], 'Customer support') }}
                    </li>
                    <li class="flex items-center gap-2 text-gray-400 text-sm">
                        <svg class="w-4 h-4 text-teal-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        {{ __('catalog::catalog.service_trusted', [], 'Trusted brands') }}
                    </li>
                </ul>
            </div>

            {{-- Contact --}}
            @if($store && ($store->phone || $store->email || $store->address))
            <div>
                <h4 class="text-white font-semibold mb-4">{{ __('catalog::catalog.contact', [], 'Contact') }}</h4>
                <ul class="space-y-3 text-sm text-gray-400">
                    @if($store->phone)
                    <li class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-teal-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        <a href="tel:{{ $store->phone }}" class="hover:text-teal-400 transition-colors">{{ $store->phone }}</a>
                    </li>
                    @endif
                    @if($store->email)
                    <li class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-teal-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <a href="mailto:{{ $store->email }}" class="hover:text-teal-400 transition-colors">{{ $store->email }}</a>
                    </li>
                    @endif
                    @if($store->address || $store->city)
                    <li class="flex items-start gap-2">
                        <svg class="w-4 h-4 text-teal-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>{{ $store->address }}{{ $store->address && $store->city ? ', ' : '' }}{{ $store->city }}{{ $store->zip_code ? ' ' . $store->zip_code : '' }}</span>
                    </li>
                    @endif
                </ul>
            </div>
            @endif
        </div>

        <div class="mt-12 pt-8 border-t border-gray-800 flex flex-col sm:flex-row justify-between items-center gap-4">
            <p class="text-sm text-gray-500">&copy; {{ date('Y') }} <span class="text-white font-medium">Galena</span><span class="text-teal-400 font-medium">Medic</span>. {{ __('catalog::catalog.all_rights_reserved', [], 'All rights reserved.') }}</p>
        </div>
    </div>
</footer>
