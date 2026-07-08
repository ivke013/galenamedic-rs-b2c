{{-- Landing CTA blok (shortcode {{category:landing_cta}} u opisu). Očekuje: $landingCtaUrl, $landingCtaLabel, opciono $blockId --}}
@php
    $url = trim((string) ($landingCtaUrl ?? ''));
    $label = trim((string) ($landingCtaLabel ?? ''));
@endphp
@if($url !== '' && $label !== '')
<div class="not-prose max-w-none">
    <section class="category-landing-cta-block mb-10 md:mb-12 rounded-3xl bg-gradient-to-br from-white via-gray-50/90 to-primary/[0.06] px-6 py-10 shadow-[0_12px_40px_-12px_rgba(0,0,0,0.08)] md:px-10 md:py-12" @if(!empty($blockId)) id="category-landing-cta-{{ $blockId }}" @endif>
        <div class="mx-auto max-w-xl text-center">
            <p class="mb-6 text-lg font-medium leading-snug text-light-primary-text md:text-xl">{{ __('catalog::catalog.landing_cta_intro') }}</p>
            <a href="{{ str_starts_with($url, 'http') ? $url : url($url) }}" class="category-landing-cta-btn btn btn-primary inline-flex items-center justify-center gap-2 rounded-full px-8 py-3.5 text-sm font-semibold shadow-md shadow-primary/20 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-primary/25 md:text-base">
                <span>{{ $label }}</span>
                <i class="hgi hgi-stroke hgi-arrow-right-01 text-xl" aria-hidden="true"></i>
            </a>
        </div>
    </section>
</div>
@endif
