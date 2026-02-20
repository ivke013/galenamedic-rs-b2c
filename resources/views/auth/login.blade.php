<x-guest-layout>
    <h1 class="text-2xl font-semibold text-gray-900 mb-6">{{ __('Sign in') }}</h1>

    <x-auth-session-status class="mb-4 text-sm text-emerald-600" :status="session('status')" />

    <form id="login-form" method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('Email') }}</label>
            <input id="email" class="auth-input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1 text-sm text-red-600" />
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('Password') }}</label>
            <input id="password" class="auth-input" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1 text-sm text-red-600" />
        </div>

        <div class="flex items-center">
            <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-[#eb5202] focus:ring-[#eb5202]" name="remember">
            <label for="remember_me" class="ml-2 text-sm text-gray-600">{{ __('Remember me') }}</label>
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
            @if (Route::has('password.request'))
                <a class="auth-link" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif
            <button type="submit" id="login-submit-btn" class="auth-btn w-full sm:w-auto" data-default-text="{{ __('Sign in') }}" data-loading-text="{{ __('Signing in...') }}">
                {{ __('Sign in') }}
            </button>
        </div>
    </form>

    @push('scripts')
    <script>
    (function() {
        const form = document.getElementById('login-form');

        function showPreloader(msg) {
            let el = document.getElementById('auth-preloader');
            if (!el) {
                el = document.createElement('div');
                el.id = 'auth-preloader';
                el.innerHTML = '<div class="spinner"></div><span class="auth-preloader-msg"></span>';
                document.body.appendChild(el);
            }
            const msgEl = el.querySelector('.auth-preloader-msg');
            if (msgEl) msgEl.textContent = msg || '{{ __("Signing in...") }}';
            el.style.display = 'flex';
        }

        function hidePreloader() {
            const el = document.getElementById('auth-preloader');
            if (el) el.style.display = 'none';
        }

        function setButtonLoading(loading) {
            const btn = document.getElementById('login-submit-btn');
            if (!btn) return;
            if (loading) {
                btn.disabled = true;
                btn.dataset.originalText = btn.textContent;
                btn.textContent = btn.dataset.loadingText || '{{ __("Signing in...") }}';
            } else {
                btn.disabled = false;
                btn.textContent = btn.dataset.originalText || btn.dataset.defaultText || '{{ __("Sign in") }}';
            }
        }

        function showErrors(errors) {
            const ul = document.createElement('ul');
            ul.className = 'list-none text-sm text-red-600 space-y-1 mb-4';
            for (const [field, messages] of Object.entries(errors)) {
                (Array.isArray(messages) ? messages : [messages]).forEach(msg => {
                    const li = document.createElement('li');
                    li.textContent = msg;
                    ul.appendChild(li);
                });
            }
            let container = form.querySelector('.auth-errors');
            if (!container) {
                container = document.createElement('div');
                container.className = 'auth-errors';
                form.insertBefore(container, form.firstChild);
            }
            container.innerHTML = '';
            container.appendChild(ul);
        }

        function clearErrors() {
            const container = form.querySelector('.auth-errors');
            if (container) container.innerHTML = '';
            form.querySelectorAll('.auth-input-error').forEach(el => el.classList.remove('auth-input-error'));
        }

        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                clearErrors();
                const loadingMsg = '{{ __("Signing in...") }}';
                showPreloader(loadingMsg);
                setButtonLoading(true);

                const formData = new FormData(form);
                fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(async res => {
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) throw data;
                    return data;
                })
                .then(data => {
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else {
                        hidePreloader();
                        setButtonLoading(false);
                    }
                })
                .catch(err => {
                    hidePreloader();
                    setButtonLoading(false);
                    if (err && err.errors) {
                        showErrors(err.errors);
                        Object.keys(err.errors).forEach(field => {
                            const input = form.querySelector('[name="' + field + '"]');
                            if (input) input.classList.add('auth-input-error');
                        });
                    } else {
                        const msg = (err && err.message) ? err.message : '{{ __("auth.failed") }}';
                        showErrors({ email: [msg] });
                    }
                });
            });
        }
    })();
    </script>
    @endpush
</x-guest-layout>
