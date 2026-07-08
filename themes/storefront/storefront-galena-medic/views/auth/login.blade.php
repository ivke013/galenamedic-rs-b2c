@extends('theme::layouts.app')

@section('title', __('storefront::storefront.login_page_title') . ' - ' . (function_exists('currentStore') && currentStore() ? currentStore()->name : config('app.name')))

@section('content')
<div class="bg-gray-100 min-h-[60vh] py-10 xl:py-16">
  <div class="container">
    <h1 class="text-2xl xl:text-3xl font-semibold text-light-primary-text text-center mb-8 xl:mb-12">
      {{ __('storefront::storefront.login_page_title') }}
    </h1>

    <div class="max-w-5xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-6 xl:gap-10">
      {{-- Leva kolona: Registrovani korisnici (login) --}}
      <div class="bg-white rounded-2xl border border-gray-300 shadow-sm p-6 xl:p-10 flex flex-col">
        <h2 class="text-lg xl:text-xl font-semibold text-light-primary-text mb-2">
          {{ __('storefront::storefront.registered_users') }}
        </h2>
        <p class="text-sm text-light-secondary-text mb-6">
          {{ __('storefront::storefront.registered_users_intro') }}
        </p>

        <form id="login-page-form" method="POST" action="{{ route('login') }}" class="flex flex-col gap-y-5 flex-1">
          @csrf
          <div id="login-page-errors" class="hidden mb-2 rounded-2xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800"></div>

          <div class="relative w-full">
            <input type="email" name="email" id="login-page-email" value="{{ old('email') }}" required autocomplete="username"
              class="form-control input-group medium rounded-[80px] px-4 py-3 border border-gray-300 w-full focus:outline-none focus:border-primary"
              placeholder="{{ __('storefront::storefront.email') }}">
            <label for="login-page-email" class="block text-xs text-light-secondary-text mt-1.5 ml-1">
              {{ __('storefront::storefront.email') }}
            </label>
          </div>

          <div class="relative w-full">
            <input type="password" name="password" id="login-page-password" required autocomplete="current-password"
              class="form-control input-group medium rounded-[80px] px-4 py-3 border border-gray-300 w-full focus:outline-none focus:border-primary"
              placeholder="{{ __('storefront::storefront.password') }}">
            <label for="login-page-password" class="block text-xs text-light-secondary-text mt-1.5 ml-1">
              {{ __('storefront::storefront.password') }}
            </label>
          </div>

          <div class="flex items-center gap-x-2">
            <input type="checkbox" id="login-page-show-password" class="rounded border-gray-300 text-primary focus:ring-primary" aria-label="{{ __('storefront::storefront.show_password') }}">
            <label for="login-page-show-password" class="text-sm text-light-secondary-text">{{ __('storefront::storefront.show_password') }}</label>
          </div>

          <div class="flex items-center gap-x-2">
            <input type="checkbox" id="login-page-remember" name="remember" class="rounded border-gray-300 text-primary focus:ring-primary">
            <label for="login-page-remember" class="text-sm text-light-secondary-text">{{ __('Remember me') }}</label>
          </div>

          <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-1">
            <a href="{{ route('password.request') }}" class="text-primary font-semibold text-sm hover:underline">
              {{ __('storefront::storefront.forgot_password_question') }}
            </a>
            <button type="submit" id="login-page-submit" class="btn btn-primary btn-large rounded-[80px] px-8" data-loading-text="{{ __('storefront::storefront.loading') }}">
              {{ __('storefront::storefront.login') }}
            </button>
          </div>

          <p class="text-xs text-light-secondary-text mt-auto pt-4">
            {{ __('storefront::storefront.required_fields_note') }}
          </p>
        </form>
      </div>

      {{-- Desna kolona: Novi korisnik (registracija CTA) --}}
      <div class="bg-white rounded-2xl border border-gray-300 shadow-sm p-6 xl:p-10 flex flex-col justify-center">
        <h2 class="text-lg xl:text-xl font-semibold text-light-primary-text mb-2">
          {{ __('storefront::storefront.new_user') }}
        </h2>
        <p class="text-sm text-light-secondary-text mb-8">
          {{ __('storefront::storefront.new_user_intro') }}
        </p>
        <a href="{{ route('register') }}" class="btn btn-primary btn-large rounded-[80px] w-full sm:w-auto inline-flex items-center justify-center">
          {{ __('storefront::storefront.register') }}
        </a>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
(function() {
  var form = document.getElementById('login-page-form');
  var submitBtn = document.getElementById('login-page-submit');
  var errorsEl = document.getElementById('login-page-errors');
  var passwordInput = document.getElementById('login-page-password');
  if (!form || !submitBtn) return;

  var showPwCb = document.getElementById('login-page-show-password');
  if (showPwCb && passwordInput) {
    showPwCb.addEventListener('change', function() {
      passwordInput.type = showPwCb.checked ? 'text' : 'password';
    });
  }

  function showErrors(msg) {
    if (!errorsEl) return;
    errorsEl.textContent = msg;
    errorsEl.classList.remove('hidden');
  }
  function hideErrors() {
    if (errorsEl) { errorsEl.classList.add('hidden'); errorsEl.textContent = ''; }
  }
  function setLoading(loading) {
    submitBtn.disabled = loading;
    submitBtn.textContent = loading ? (submitBtn.getAttribute('data-loading-text') || '...') : '{{ __("storefront::storefront.login") }}';
  }

  form.addEventListener('submit', function(e) {
    e.preventDefault();
    hideErrors();
    setLoading(true);

    var fd = new FormData(form);
    fetch(form.action, {
      method: 'POST',
      body: fd,
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      }
    })
    .then(function(res) { return res.json().then(function(data) { return { ok: res.ok, status: res.status, data: data }; }); })
    .then(function(result) {
      if (result.ok && result.data && result.data.redirect) {
        window.location.href = result.data.redirect;
        return;
      }
      if (result.status === 422 && result.data && result.data.errors) {
        var msg = Object.keys(result.data.errors).map(function(k) { return (result.data.errors[k] || []).join(' '); }).filter(Boolean).join(' ');
        showErrors(msg || (result.data && result.data.message) || '{{ __("auth.failed") }}');
      } else if (result.data && result.data.message) {
        showErrors(result.data.message);
      } else {
        showErrors('{{ __("auth.failed") }}');
      }
    })
    .catch(function() {
      showErrors('{{ __("An error occurred. Please try again.") }}');
    })
    .finally(function() {
      setLoading(false);
    });
  });
})();
</script>
@endpush
@endsection
