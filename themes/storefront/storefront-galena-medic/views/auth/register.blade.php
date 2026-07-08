@extends('theme::layouts.app')

@section('title', __('storefront::storefront.register') . ' - ' . (function_exists('currentStore') && currentStore() ? currentStore()->name : config('app.name')))

@section('content')
<div class="bg-gray-100 min-h-[60vh] py-10 xl:py-16">
  <div class="container">
    <h1 class="text-2xl xl:text-3xl font-semibold text-light-primary-text text-center mb-8 xl:mb-12">
      {{ __('storefront::storefront.register') }}
    </h1>

    <div class="max-w-5xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-6 xl:gap-10">
      {{-- Leva kolona: Registracija --}}
      <div class="bg-white rounded-2xl border border-gray-300 shadow-sm p-6 xl:p-10 flex flex-col">
        <h2 class="text-lg xl:text-xl font-semibold text-light-primary-text mb-2">
          {{ __('storefront::storefront.new_user') }}
        </h2>
        <p class="text-sm text-light-secondary-text mb-6">
          {{ __('storefront::storefront.new_user_intro') }}
        </p>

        <form id="register-page-form" method="POST" action="{{ route('register') }}" class="flex flex-col gap-y-5 flex-1">
          @csrf
          <div id="register-page-errors" class="hidden mb-2 rounded-2xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800"></div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="relative w-full">
              <input type="text" name="first_name" id="register-page-first-name" value="{{ old('first_name') }}" required autocomplete="given-name"
                class="form-control input-group medium rounded-[80px] px-4 py-3 border border-gray-300 w-full focus:outline-none focus:border-primary"
                placeholder="{{ __('storefront::storefront.first_name') }}">
              <label for="register-page-first-name" class="block text-xs text-light-secondary-text mt-1.5 ml-1">
                {{ __('storefront::storefront.first_name') }}
              </label>
            </div>
            <div class="relative w-full">
              <input type="text" name="last_name" id="register-page-last-name" value="{{ old('last_name') }}" required autocomplete="family-name"
                class="form-control input-group medium rounded-[80px] px-4 py-3 border border-gray-300 w-full focus:outline-none focus:border-primary"
                placeholder="{{ __('storefront::storefront.last_name') }}">
              <label for="register-page-last-name" class="block text-xs text-light-secondary-text mt-1.5 ml-1">
                {{ __('storefront::storefront.last_name') }}
              </label>
            </div>
          </div>

          <div class="relative w-full">
            <input type="email" name="email" id="register-page-email" value="{{ old('email') }}" required autocomplete="username"
              class="form-control input-group medium rounded-[80px] px-4 py-3 border border-gray-300 w-full focus:outline-none focus:border-primary"
              placeholder="{{ __('storefront::storefront.email') }}">
            <label for="register-page-email" class="block text-xs text-light-secondary-text mt-1.5 ml-1">
              {{ __('storefront::storefront.email') }}
            </label>
          </div>

          <div class="relative w-full">
            <input type="password" name="password" id="register-page-password" required autocomplete="new-password"
              class="form-control input-group medium rounded-[80px] px-4 py-3 border border-gray-300 w-full focus:outline-none focus:border-primary"
              placeholder="{{ __('storefront::storefront.password') }}">
            <label for="register-page-password" class="block text-xs text-light-secondary-text mt-1.5 ml-1">
              {{ __('storefront::storefront.password') }}
            </label>
          </div>

          <div class="relative w-full">
            <input type="password" name="password_confirmation" id="register-page-password-confirmation" required autocomplete="new-password"
              class="form-control input-group medium rounded-[80px] px-4 py-3 border border-gray-300 w-full focus:outline-none focus:border-primary"
              placeholder="{{ __('storefront::storefront.confirm_password') }}">
            <label for="register-page-password-confirmation" class="block text-xs text-light-secondary-text mt-1.5 ml-1">
              {{ __('storefront::storefront.confirm_password') }}
            </label>
          </div>

          @if(config('customer.require_terms', true))
          <label class="flex items-center gap-x-2 cursor-pointer">
            <input type="checkbox" name="terms" value="1" required class="rounded border-gray-300 text-primary focus:ring-primary">
            <span class="text-sm text-light-primary-text">{{ __('customer::customer.terms_agree') }}</span>
          </label>
          @endif

          <div>
            <button type="submit" id="register-page-submit" class="btn btn-primary btn-large rounded-[80px] w-full" data-loading-text="{{ __('storefront::storefront.loading') }}">
              {{ __('storefront::storefront.create_account_btn') }}
            </button>
          </div>

          <p class="text-xs text-light-secondary-text mt-auto pt-4">
            {{ __('storefront::storefront.required_fields_note') }}
          </p>
        </form>
      </div>

      {{-- Desna kolona: Već imate nalog (prijava CTA) --}}
      <div class="bg-white rounded-2xl border border-gray-300 shadow-sm p-6 xl:p-10 flex flex-col justify-center">
        <h2 class="text-lg xl:text-xl font-semibold text-light-primary-text mb-2">
          {{ __('storefront::storefront.registered_users') }}
        </h2>
        <p class="text-sm text-light-secondary-text mb-8">
          {{ __('storefront::storefront.registered_users_intro') }}
        </p>
        <a href="{{ route('login') }}" class="btn btn-primary btn-large rounded-[80px] w-full sm:w-auto inline-flex items-center justify-center">
          {{ __('storefront::storefront.login') }}
        </a>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
(function() {
  var form = document.getElementById('register-page-form');
  var submitBtn = document.getElementById('register-page-submit');
  var errorsEl = document.getElementById('register-page-errors');
  if (!form || !submitBtn) return;

  function showErrors(msg) {
    if (errorsEl) { errorsEl.textContent = msg; errorsEl.classList.remove('hidden'); }
  }
  function hideErrors() {
    if (errorsEl) { errorsEl.classList.add('hidden'); errorsEl.textContent = ''; }
  }
  function setLoading(loading) {
    submitBtn.disabled = loading;
    submitBtn.textContent = loading ? (submitBtn.getAttribute('data-loading-text') || '...') : '{{ __("storefront::storefront.create_account_btn") }}';
  }

  form.addEventListener('submit', function(e) {
    e.preventDefault();
    hideErrors();
    setLoading(true);

    var fd = new FormData(form);
    fetch(form.action, {
      method: 'POST',
      body: fd,
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
    .then(function(res) { return res.json().then(function(data) { return { ok: res.ok, status: res.status, data: data }; }).catch(function() { return { ok: res.ok, status: res.status, data: {} }; }); })
    .then(function(result) {
      if (result.ok && result.data && result.data.redirect) {
        window.location.href = result.data.redirect;
        return;
      }
      if (result.status === 422 && result.data && result.data.errors) {
        var msg = Object.keys(result.data.errors).map(function(k) { return (result.data.errors[k] || []).join(' '); }).filter(Boolean).join(' ');
        showErrors(msg || (result.data.message || '{{ __("auth.failed") }}'));
      } else if (result.data && result.data.message) {
        showErrors(result.data.message);
      } else {
        showErrors('{{ __("An error occurred. Please try again.") }}');
      }
    })
    .catch(function() { showErrors('{{ __("An error occurred. Please try again.") }}'); })
    .finally(function() { setLoading(false); });
  });
})();
</script>
@endpush
@endsection
