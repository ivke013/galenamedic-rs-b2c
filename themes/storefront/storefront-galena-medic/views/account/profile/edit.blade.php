@extends('account.layout')

@section('breadcrumb_current', __('storefront::storefront.account_profile'))

@section('account_content')
<div class="flex flex-col gap-y-6">
    <div class="mb-6">
        <h3 class="text-light-primary-text">{{ __('storefront::storefront.profile_page_title') }}</h3>
    </div>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}" class="hidden">@csrf</form>

    {{-- Personal Information --}}
    <div class="border border-gray-300 rounded-2xl">
        <div class="py-4 px-6 bg-gray-200 rounded-t-2xl">
            <h5 class="text-light-primary-text">{{ __('Personal Information') }}</h5>
        </div>
        <div class="px-6 py-6">
            <div class="flex flex-col gap-y-6">
                <div class="flex items-center justify-center">
                    <div class="w-[144px] h-[144px] flex items-center justify-center border-2 border-dashed border-gray-300 rounded-full hover:border-primary transition-all duration-300 ease-in-out">
                        <label class="flex flex-col items-center justify-center w-[128px] h-[128px] bg-[#F4F5F6] rounded-full cursor-pointer">
                            <input type="file" class="hidden" accept="image/*">
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M3 8C3 8.55 3.45 9 4 9C4.55 9 5 8.55 5 8V6H7C7.55 6 8 5.55 8 5C8 4.45 7.55 4 7 4H5V2C5 1.45 4.55 1 4 1C3.45 1 3 1.45 3 2V4H1C0.45 4 0 4.45 0 5C0 5.55 0.45 6 1 6H3V8Z" fill="#495057"></path>
                                <circle cx="13" cy="14" r="3" fill="#495057"></circle>
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M17.83 6H21C22.1 6 23 6.9 23 8V20C23 21.1 22.1 22 21 22H5C3.9 22 3 21.1 3 20V9.72C3.3 9.89 3.63 10 4 10C5.1 10 6 9.1 6 8V7H7C8.1 7 9 6.1 9 5C9 4.63 8.89 4.3 8.72 4H15.12C15.68 4 16.22 4.24 16.59 4.65L17.83 6ZM8 14C8 16.76 10.24 19 13 19C15.76 19 18 16.76 18 14C18 11.24 15.76 9 13 9C10.24 9 8 11.24 8 14Z" fill="#495057"></path>
                            </svg>
                            <span class="mt-1 text-xs leading-[18px]">{{ __('Upload photo') }}</span>
                        </label>
                    </div>
                </div>
                @php $nameParts = explode(' ', trim($user->name ?? ''), 2); @endphp
                <form method="post" action="{{ route('profile.update') }}" class="flex flex-col gap-y-6">
                    @csrf
                    @method('patch')
                    <div class="grid xl:grid-cols-2 md:grid-cols-2 grid-cols-1 md:gap-x-4 gap-x-0 gap-y-6">
                        <div class="xl:col-span-1 md:col-span-1 col-span-1">
                            <div class="relative w-full">
                                <input type="text" id="first_name" name="first_name" value="{{ old('first_name', $user->first_name ?? $nameParts[0] ?? '') }}"
                                    class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none w-full border border-gray-300 text-light-primary-text @error('first_name') border-red-500 @enderror"
                                    placeholder="{{ __('First Name') }}" required autofocus autocomplete="given-name" />
                                <label for="first_name" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1 text-light-primary-text">
                                    {{ __('First Name') }}
                                </label>
                            </div>
                            @error('first_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="xl:col-span-1 md:col-span-1 col-span-1">
                            <div class="relative w-full">
                                <input type="text" id="last_name" name="last_name" value="{{ old('last_name', $user->last_name ?? ($nameParts[1] ?? '')) }}"
                                    class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none w-full border border-gray-300 text-light-primary-text @error('last_name') border-red-500 @enderror"
                                    placeholder="{{ __('Last Name') }}" required autocomplete="family-name" />
                                <label for="last_name" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1 text-light-primary-text">
                                    {{ __('Last Name') }}
                                </label>
                            </div>
                            @error('last_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="grid xl:grid-cols-2 md:grid-cols-2 grid-cols-1 md:gap-x-4 gap-x-0 gap-y-6">
                        <div class="xl:col-span-1 md:col-span-1 col-span-1">
                            <div class="relative w-full">
                                <input type="tel" id="contact_1" name="contact_1" value="{{ old('contact_1', $user->contact_1 ?? '') }}"
                                    class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none w-full border border-gray-300 text-light-primary-text @error('contact_1') border-red-500 @enderror"
                                    placeholder="{{ __('Phone Number') }}" autocomplete="tel" />
                                <label for="contact_1" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1 text-light-primary-text">
                                    {{ __('Phone Number') }}
                                </label>
                            </div>
                            @error('contact_1')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="xl:col-span-1 md:col-span-1 col-span-1">
                            <div class="relative w-full">
                                <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}"
                                    class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none w-full border border-gray-300 text-light-primary-text @error('email') border-red-500 @enderror"
                                    placeholder="{{ __('Email Address') }}" required autocomplete="username" />
                                <label for="email" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1 text-light-primary-text">
                                    {{ __('Email Address') }}
                                </label>
                            </div>
                            @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            @if($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && !$user->hasVerifiedEmail())
                            <div class="mt-2 text-sm text-light-secondary-text">
                                {{ __('Your email address is unverified.') }}
                                <button type="submit" form="send-verification" class="underline text-primary hover:no-underline">{{ __('Click here to re-send the verification email.') }}</button>
                                @if(session('status') === 'verification-link-sent')<span class="block mt-1 text-green-600 font-medium">{{ __('A new verification link has been sent to your email address.') }}</span>@endif
                            </div>
                            @endif
                        </div>
                    </div>
                    <div class="text-end">
                        <button type="submit" class="btn btn-primary btn-large md:px-[42px] w-[45%] md:w-auto py-[11px] rounded-[100px]">
                            {{ __('Save') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Password Change --}}
    <div class="border border-gray-300 rounded-2xl">
        <div class="py-4 px-6 bg-gray-200 rounded-t-2xl">
            <h5 class="text-light-primary-text">{{ __('Password Change') }}</h5>
        </div>
        <div class="px-6 py-6">
            <form method="post" action="{{ route('password.update') }}" class="flex flex-col gap-y-6">
                @csrf
                @method('put')
                <div class="relative w-full">
                    <input type="password" id="current_password" name="current_password"
                        class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none w-full border border-gray-300 text-light-primary-text @error('current_password', 'updatePassword') border-red-500 @enderror"
                        placeholder="{{ __('Current Password') }}" autocomplete="current-password" />
                    <label for="current_password" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1 text-light-primary-text">
                        {{ __('Current Password') }}
                    </label>
                </div>
                @error('current_password', 'updatePassword')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                <div class="relative w-full">
                    <input type="password" id="password" name="password"
                        class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none w-full border border-gray-300 text-light-primary-text @error('password', 'updatePassword') border-red-500 @enderror"
                        placeholder="{{ __('New Password') }}" autocomplete="new-password" />
                    <label for="password" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1 text-light-primary-text">
                        {{ __('New Password') }}
                    </label>
                </div>
                @error('password', 'updatePassword')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                <div class="relative w-full">
                    <input type="password" id="password_confirmation" name="password_confirmation"
                        class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none w-full border border-gray-300 text-light-primary-text"
                        placeholder="{{ __('Confirm New Password') }}" autocomplete="new-password" />
                    <label for="password_confirmation" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1 text-light-primary-text">
                        {{ __('Confirm New Password') }}
                    </label>
                </div>
                <div class="text-end">
                    <button type="submit" class="btn btn-primary btn-large md:px-[22px] w-[45%] md:w-auto py-[11px] rounded-[100px]">
                        {{ __('Save Changes') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete Account --}}
    <div class="border border-gray-300 rounded-2xl">
        <div class="py-4 px-6 bg-gray-200 rounded-t-2xl">
            <h5 class="text-light-primary-text">{{ __('Delete Account') }}</h5>
        </div>
        <div class="px-6 py-6">
            <p class="text-light-secondary-text text-sm mb-4">{{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}</p>
            <form method="post" action="{{ route('profile.destroy') }}" onsubmit="return confirm('{{ __('Are you sure you want to delete your account?') }}');">
                @csrf
                @method('delete')
                <div class="mb-4">
                    <div class="relative w-full">
                        <input type="password" name="password" id="delete_password"
                            class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none w-full border border-gray-300 text-light-primary-text @error('password', 'userDeletion') border-red-500 @enderror"
                            placeholder="{{ __('Password') }}" required />
                        <label for="delete_password" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1 text-light-primary-text">
                            {{ __('Password') }}
                        </label>
                    </div>
                    @error('password', 'userDeletion')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn btn-error btn-large py-[11px] px-6 rounded-[100px]">
                    {{ __('Delete Account') }}
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
