@extends('theme::layouts.app')

@section('title', __('storefront::storefront.forgot_password_title') . ' - ' . (function_exists('currentStore') && currentStore() ? currentStore()->name : config('app.name')))

@section('content')
<div class="bg-gray-100 min-h-[60vh] py-10 xl:py-16">
  <div class="container">
    <h1 class="text-2xl xl:text-3xl font-semibold text-light-primary-text text-center mb-8 xl:mb-12">
      {{ __('storefront::storefront.forgot_password_title') }}
    </h1>

    <div class="max-w-5xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-6 xl:gap-10">
      {{-- Leva kolona: Zaboravljena lozinka --}}
      <div class="bg-white rounded-2xl border border-gray-300 shadow-sm p-6 xl:p-10 flex flex-col">
        <h2 class="text-lg xl:text-xl font-semibold text-light-primary-text mb-2">
          {{ __('storefront::storefront.forgot_password_title') }}
        </h2>
        <p class="text-sm text-light-secondary-text mb-6">
          {{ __('storefront::storefront.forgot_password_intro') }}
        </p>

        <form id="forgot-password-page-form" method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-y-5 flex-1">
          @csrf
          <div id="forgot-page-errors" class="hidden mb-2 rounded-2xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800"></div>
          <div id="forgot-page-success" class="hidden mb-2 rounded-2xl border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-800"></div>

          <div class="relative w-full">
            <input type="email" name="email" id="forgot-page-email" value="{{ old('email') }}" required autofocus
              class="form-control input-group medium rounded-[80px] px-4 py-3 border border-gray-300 w-full focus:outline-none focus:border-primary"
              placeholder="{{ __('storefront::storefront.email') }}">
            <label for="forgot-page-email" class="block text-xs text-light-secondary-text mt-1.5 ml-1">
              {{ __('storefront::storefront.email') }}
            </label>
          </div>

          <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-1">
            <a href="{{ route('login') }}" class="text-primary font-semibold text-sm hover:underline">
              {{ __('storefront::storefront.back_to_login') }}
            </a>
            <button type="submit" id="forgot-page-submit" class="btn btn-primary btn-large rounded-[80px] px-8" data-loading-text="{{ __('storefront::storefront.loading') }}">
              {{ __('storefront::storefront.email_reset_link') }}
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
  var form = document.getElementById('forgot-password-page-form');
  var submitBtn = document.getElementById('forgot-page-submit');
  var errorsEl = document.getElementById('forgot-page-errors');
  var successEl = document.getElementById('forgot-page-success');
  if (!form || !submitBtn) return;

  function showErrors(msg) {
    if (successEl) successEl.classList.add('hidden');
    if (errorsEl) { errorsEl.textContent = msg; errorsEl.classList.remove('hidden'); }
  }
  function showSuccess(msg) {
    if (errorsEl) errorsEl.classList.add('hidden');
    if (successEl) { successEl.textContent = msg; successEl.classList.remove('hidden'); }
  }
  function setLoading(loading) {
    submitBtn.disabled = loading;
    submitBtn.textContent = loading ? (submitBtn.getAttribute('data-loading-text') || '...') : '{{ __("storefront::storefront.email_reset_link") }}';
  }

  form.addEventListener('submit', function(e) {
    e.preventDefault();
    if (errorsEl) errorsEl.classList.add('hidden');
    if (successEl) successEl.classList.add('hidden');
    setLoading(true);

    var fd = new FormData(form);
    fetch(form.action, {
      method: 'POST',
      body: fd,
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
    .then(function(res) { return res.text().then(function(t) { return { ok: res.ok, status: res.status, text: t }; }); })
    .then(function(r) {
      var data = null;
      try { data = r.text ? JSON.parse(r.text) : null; } catch (e) {}
      if (r.ok && data && data.success && data.message) {
        showSuccess(data.message);
        form.querySelector('input[name="email"]').value = '';
      } else if (r.status === 422 && data && (data.errors || data.message)) {
        var msg = data.errors && data.errors.email ? (Array.isArray(data.errors.email) ? data.errors.email.join(' ') : data.errors.email) : (data.message || '{{ __("auth.failed") }}');
        showErrors(msg);
      } else if (data && data.message) {
        showErrors(data.message);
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
