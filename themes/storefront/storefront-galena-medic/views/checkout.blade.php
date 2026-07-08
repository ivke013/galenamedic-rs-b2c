@extends('theme::layouts.app')

@php
    $store = function_exists('currentStore') ? currentStore() : null;
    $isGuest = !auth()->check();
@endphp

@section('title', __('checkout::checkout.checkout') . ' - ' . ($store->name ?? config('app.name')))

@section('content')
    <!-- Breadcrumb -->
    <div class="container py-12">
        <div class="breadcrumb">
            <ul>
                <li>
                    <a href="{{ url('/') }}">
                        <span class="inline-flex items-center justify-center">
                            <i class="hgi hgi-stroke hgi-home-01 text-2xl leading-6"></i>
                        </span>
                        {{ __('catalog::catalog.home') }}
                    </a>
                </li>
                <li class="text-light-disabled-text">&#8226;</li>
                <li><span class="text-sm leading-[22px]">{{ __('checkout::checkout.checkout') }}</span></li>
            </ul>
        </div>
    </div>

    <!-- Checkout Section -->
    <div class="pb-[70px]">
        <div class="container">
            @if(session('info'))
                <div class="mb-6 flex items-center gap-x-3 rounded-2xl border border-gray-300 bg-[rgba(0,171,85,0.08)] px-5 py-4 text-base font-medium text-light-primary-text shadow-sm">
                    <span class="flex size-10 flex-shrink-0 items-center justify-center rounded-full bg-primary-lighter">
                        <i class="hgi hgi-stroke hgi-tick-02 text-xl leading-6 text-primary"></i>
                    </span>
                    <span>{{ session('info') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-6 flex items-center gap-x-3 rounded-2xl border border-gray-300 bg-red-50 px-5 py-4 text-base font-medium text-red-800 shadow-sm">
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <form action="{{ route('checkout.store') }}" method="post">
                @csrf
                <div class="grid grid-cols-12 gap-x-6 gap-y-6">
                    <!-- Left column: forms -->
                    <div class="xl:col-span-8 col-span-12">
                        <div class="flex flex-col gap-y-6">
                            @if($isGuest)
                            <div class="border border-gray-300 rounded-2xl">
                                <div class="py-4 px-6 bg-gray-200 rounded-t-2xl">
                                    <h5 class="text-light-primary-text">{{ __('checkout::checkout.already_have_account') }}</h5>
                                </div>
                                <div class="md:px-6 px-3 py-6">
                                    <p class="inline-flex items-center gap-x-2.5 font-semibold text-base leading-[26px] text-light-primary-text">
                                        <a href="#" class="login-page-btn text-primary hover:underline">{{ __('checkout::checkout.login') }}</a>
                                        {{ __('checkout::checkout.or') }}
                                        <a href="#" class="register-page-btn text-primary hover:underline">{{ __('checkout::checkout.create_account') }}</a>
                                    </p>
                                </div>
                            </div>
                            @endif

                            <!-- Billing / Shipping Address -->
                            <div class="border border-gray-300 rounded-2xl">
                                <div class="py-4 px-6 bg-gray-200 rounded-t-2xl">
                                    <h5 class="text-light-primary-text">{{ __('checkout::checkout.billing_address') }}</h5>
                                </div>
                                <div class="md:px-6 px-3 py-6">
                                    <div class="flex flex-col gap-y-6">
                                        <div class="grid xl:grid-cols-2 md:grid-cols-2 grid-cols-1 md:gap-x-4 gap-x-0 gap-y-6">
                                            <div class="relative w-full">
                                                <input type="text" name="billing_address[first_name]" id="billing_first_name" value="{{ old('billing_address.first_name', auth()->user()?->first_name) }}" required
                                                    class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none border border-gray-300 w-full"
                                                    placeholder=" " />
                                                <label for="billing_first_name" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1">{{ __('checkout::checkout.first_name') }}</label>
                                                @error('billing_address.first_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                            </div>
                                            <div class="relative w-full">
                                                <input type="text" name="billing_address[last_name]" id="billing_last_name" value="{{ old('billing_address.last_name', auth()->user()?->last_name) }}" required
                                                    class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none border border-gray-300 w-full"
                                                    placeholder=" " />
                                                <label for="billing_last_name" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1">{{ __('checkout::checkout.last_name') }}</label>
                                                @error('billing_address.last_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                            </div>
                                        </div>
                                        <div class="grid xl:grid-cols-2 md:grid-cols-2 grid-cols-1 md:gap-x-4 gap-x-0 gap-y-6">
                                            <div class="relative w-full">
                                                <input type="text" name="customer[phone]" id="customer_phone" value="{{ old('customer.phone', auth()->user()?->phone) }}"
                                                    class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none border border-gray-300 w-full"
                                                    placeholder=" " />
                                                <label for="customer_phone" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1">{{ __('checkout::checkout.phone') }}</label>
                                            </div>
                                            <div class="relative w-full">
                                                <input type="email" name="customer[email]" id="customer_email" value="{{ old('customer.email', auth()->user()?->email) }}" required
                                                    class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none border border-gray-300 w-full"
                                                    placeholder=" " />
                                                <label for="customer_email" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1">{{ __('checkout::checkout.email') }}</label>
                                                @error('customer.email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                            </div>
                                        </div>
                                        <div class="relative w-full">
                                            <input type="text" name="customer[name]" id="customer_name" value="{{ old('customer.name', auth()->user()?->full_name ?? auth()->user()?->name) }}" required
                                                class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none border border-gray-300 w-full"
                                                placeholder=" " />
                                            <label for="customer_name" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1">{{ __('checkout::checkout.customer') }}</label>
                                            @error('customer.name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                        </div>
                                        <div class="relative w-full">
                                            <input type="text" name="billing_address[company]" id="billing_company" value="{{ old('billing_address.company') }}"
                                                class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none border border-gray-300 w-full"
                                                placeholder=" " />
                                            <label for="billing_company" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1">{{ __('checkout::checkout.company') }}</label>
                                        </div>
                                        <div class="relative w-full">
                                            <input type="text" name="billing_address[street]" id="billing_street" value="{{ old('billing_address.street') }}" required
                                                class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none border border-gray-300 w-full"
                                                placeholder=" " />
                                            <label for="billing_street" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1">{{ __('checkout::checkout.street') }}</label>
                                            @error('billing_address.street')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                        </div>
                                        <div class="grid xl:grid-cols-2 md:grid-cols-2 grid-cols-1 md:gap-x-4 gap-x-0 gap-y-6">
                                            <div class="relative w-full">
                                                <input type="text" name="billing_address[city]" id="billing_city" value="{{ old('billing_address.city') }}" required
                                                    class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none border border-gray-300 w-full"
                                                    placeholder=" " />
                                                <label for="billing_city" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1">{{ __('checkout::checkout.city') }}</label>
                                                @error('billing_address.city')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                            </div>
                                            <div class="relative w-full">
                                                <input type="text" name="billing_address[zip]" id="billing_zip" value="{{ old('billing_address.zip') }}"
                                                    class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none border border-gray-300 w-full"
                                                    placeholder=" " />
                                                <label for="billing_zip" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1">{{ __('checkout::checkout.zip') }}</label>
                                            </div>
                                        </div>
                                        <div class="grid xl:grid-cols-2 md:grid-cols-2 grid-cols-1 md:gap-x-4 gap-x-0 gap-y-6">
                                            <div class="relative w-full">
                                                <input type="text" name="billing_address[country]" id="billing_country" value="{{ old('billing_address.country') }}"
                                                    class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none border border-gray-300 w-full"
                                                    placeholder=" " />
                                                <label for="billing_country" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1">{{ __('checkout::checkout.country') }}</label>
                                            </div>
                                            <div class="relative w-full">
                                                <input type="text" name="billing_address[phone]" id="billing_phone" value="{{ old('billing_address.phone') }}"
                                                    class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none border border-gray-300 w-full"
                                                    placeholder=" " />
                                                <label for="billing_phone" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1">{{ __('checkout::checkout.phone') }}</label>
                                            </div>
                                        </div>

                                        @if($checkoutData['requires_shipping'] ?? true)
                                        <label class="flex items-center cursor-pointer gap-x-2">
                                            <span class="has-[input:checked]:hover:bg-[#00AB55]/8 flex items-center justify-center w-10 h-10 bg-transparent rounded-full hover:bg-[#919EAB]/8 transition-colors duration-300 ease-in-out">
                                                <span class="relative inline-flex w-5 h-5 items-center justify-center">
                                                    <input type="checkbox" name="same_as_billing" value="1" {{ old('same_as_billing', true) ? 'checked' : '' }} class="peer appearance-none w-full h-full border-2 focus:outline-none checked:border-none border-gray-300 rounded-sm bg-white checked:bg-primary transition-all" />
                                                    <span class="absolute inset-0 inline-flex items-center justify-center text-white opacity-0 peer-checked:opacity-100 transition-all">
                                                        <i class="hgi hgi-stroke hgi-tick-02 text-[18px] leading-[18px]"></i>
                                                    </span>
                                                </span>
                                            </span>
                                            <span class="text-light-primary-text text-sm leading-[22px] font-normal">{{ __('checkout::checkout.same_as_billing') }}</span>
                                        </label>
                                        <div id="shipping-fields" class="hidden pt-2 border-t border-gray-300 flex flex-col gap-y-6">
                                            <h6 class="text-light-primary-text font-semibold">{{ __('checkout::checkout.shipping_address') }}</h6>
                                            <input type="text" name="shipping_address[first_name]" value="{{ old('shipping_address.first_name') }}" class="form-control input-group medium rounded-[80px] px-3.5 border border-gray-300 w-full" placeholder="{{ __('checkout::checkout.first_name') }}" />
                                            <input type="text" name="shipping_address[last_name]" value="{{ old('shipping_address.last_name') }}" class="form-control input-group medium rounded-[80px] px-3.5 border border-gray-300 w-full" placeholder="{{ __('checkout::checkout.last_name') }}" />
                                            <input type="text" name="shipping_address[street]" value="{{ old('shipping_address.street') }}" class="form-control input-group medium rounded-[80px] px-3.5 border border-gray-300 w-full" placeholder="{{ __('checkout::checkout.street') }}" />
                                            <input type="text" name="shipping_address[city]" value="{{ old('shipping_address.city') }}" class="form-control input-group medium rounded-[80px] px-3.5 border border-gray-300 w-full" placeholder="{{ __('checkout::checkout.city') }}" />
                                            <input type="text" name="shipping_address[zip]" value="{{ old('shipping_address.zip') }}" class="form-control input-group medium rounded-[80px] px-3.5 border border-gray-300 w-full" placeholder="{{ __('checkout::checkout.zip') }}" />
                                            <input type="text" name="shipping_address[country]" value="{{ old('shipping_address.country') }}" class="form-control input-group medium rounded-[80px] px-3.5 border border-gray-300 w-full" placeholder="{{ __('checkout::checkout.country') }}" />
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- Payment -->
                            <div class="border border-gray-300 rounded-2xl">
                                <div class="py-4 px-6 bg-gray-200 rounded-t-2xl">
                                    <h5 class="text-light-primary-text">{{ __('checkout::checkout.payment') }}</h5>
                                </div>
                                <div class="md:px-6 px-3 py-6">
                                    <div class="border border-gray-300 w-full px-3 py-4 rounded-xl">
                                        <label class="flex items-center gap-x-2 cursor-pointer">
                                            <span class="has-[input:checked]:hover:bg-[#00AB55]/8 flex items-center justify-center w-9 h-9 bg-transparent rounded-full hover:bg-[#919EAB]/8 transition-colors duration-300 ease-in-out">
                                                <span class="relative inline-flex w-5 h-5 items-center justify-center">
                                                    <input type="radio" name="payment_method" value="bank_transfer" checked class="peer appearance-none w-full h-full border-2 focus:outline-none checked:border-primary border-gray-300 rounded-full bg-white transition-all" />
                                                    <span class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-2 h-2 rounded-full bg-primary opacity-0 scale-0 peer-checked:opacity-100 peer-checked:scale-100 transition-all"></span>
                                                </span>
                                            </span>
                                            <span class="text-light-primary-text">{{ __('checkout::checkout.bank_transfer') }}</span>
                                        </label>
                                        <p class="payment-content pt-4 pl-2 text-sm text-light-secondary-text">
                                            {{ __('checkout::checkout.bank_transfer_help') }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right column: Order Summary -->
                    <div class="xl:col-span-4 col-span-12">
                        <div class="border border-gray-300 rounded-2xl md:px-6 md:py-6 px-3 py-4 flex flex-col gap-y-6 sticky top-5">
                            <h5 class="text-light-primary-text">{{ __('checkout::checkout.order_summary') }}</h5>
                            <div class="border border-gray-300 rounded-xl overflow-hidden">
                                <div class="divide-y divide-gray-300">
                                    @foreach($checkoutData['cartItems'] ?? [] as $item)
                                    <div class="flex justify-between items-center py-4 px-4">
                                        <div class="flex flex-col gap-y-1 min-w-0 flex-1 pr-3">
                                            <span class="text-light-primary-text font-semibold truncate">{{ $item['product_name'] ?? '' }}</span>
                                            <span class="text-sm text-light-secondary-text">{{ $item['quantity'] ?? 1 }} × {{ $item['price_formatted'] ?? '' }}</span>
                                        </div>
                                        <span class="text-primary font-semibold flex-shrink-0">{{ $item['line_total_formatted'] ?? '' }}</span>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="bg-gray-100 md:px-6 px-4 py-6 rounded-2xl">
                                <div class="flex flex-col gap-y-6">
                                    <div class="flex flex-col gap-y-4 pb-4 border-b border-gray-300">
                                        <p class="flex items-center justify-between text-light-primary-text">
                                            {{ __('cart.subtotal') }}<span class="text-gray-900">{{ $checkoutData['subtotalFormatted'] ?? '' }}</span>
                                        </p>
                                    </div>
                                    <h6 class="flex items-center justify-between text-light-primary-text pt-4">
                                        {{ __('cart.total') }}<span class="text-gray-900">{{ $checkoutData['subtotalFormatted'] ?? '' }}</span>
                                    </h6>
                                </div>
                            </div>
                            <a href="{{ route('cart.index') }}" class="btn btn-default outline shadow-none w-full py-[11px] rounded-[80px] text-center">
                                {{ __('cart.cart') }}
                            </a>
                            <button type="submit" class="btn btn-primary py-3 rounded-[80px] w-full">
                                {{ __('checkout::checkout.place_order') }}
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if($checkoutData['requires_shipping'] ?? true)
    @push('scripts')
    <script>
    (function() {
        var cb = document.querySelector('input[name="same_as_billing"]');
        var ship = document.getElementById('shipping-fields');
        if (cb && ship) {
            ship.classList.toggle('hidden', cb.checked);
            cb.addEventListener('change', function() {
                ship.classList.toggle('hidden', this.checked);
            });
        }
    })();
    </script>
    @endpush
    @endif
@endsection
