<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }} - {{ __('Sign in') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            body { font-family: 'Inter', system-ui, sans-serif; }
            .auth-page {
                min-height: 100vh;
                background: linear-gradient(135deg, #2d2a26 0%, #373330 50%, #2d2a26 100%);
            }
            .auth-card {
                background: #fff;
                border-radius: 12px;
                box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08), 0 2px 4px -2px rgba(0, 0, 0, 0.06);
                border: 1px solid #e2e8f0;
            }
            .auth-input {
                width: 100%;
                padding: 0.625rem 0.875rem;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                font-size: 0.9375rem;
                transition: border-color 0.15s, box-shadow 0.15s;
            }
            .auth-input:focus {
                outline: none;
                border-color: #eb5202;
                box-shadow: 0 0 0 3px rgba(235, 82, 2, 0.2);
            }
            .auth-input.auth-input-error {
                border-color: #dc2626;
            }
            .auth-btn {
                background-color: #eb5202;
                border: 1px solid #eb5202;
                color: #fff;
                padding: 0.6rem 1em;
                font-weight: 600;
                font-size: 0.9375rem;
                letter-spacing: 0.025em;
                text-shadow: 1px 1px 0 rgba(0, 0, 0, 0.25);
                border-radius: 0;
                cursor: pointer;
                transition: background 0.2s, border-color 0.2s;
            }
            .auth-btn:hover {
                background-color: #d04a02;
                border-color: #d04a02;
                color: #fff;
            }
            .auth-btn:focus {
                outline: none;
                box-shadow: 0 0 0 3px rgba(235, 82, 2, 0.2);
            }
            .auth-link {
                color: #eb5202;
                font-size: 0.875rem;
            }
            .auth-link:hover {
                color: #d04a02;
            }
            #auth-preloader {
                position: fixed;
                inset: 0;
                background: rgba(0,0,0,0.5);
                z-index: 9999;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-direction: column;
                gap: 1rem;
            }
            #auth-preloader .spinner {
                width: 48px;
                height: 48px;
                border: 4px solid rgba(255,255,255,0.3);
                border-top-color: #eb5202;
                border-radius: 50%;
                animation: auth-spin 0.8s linear infinite;
                flex-shrink: 0;
            }
            #auth-preloader .auth-preloader-msg {
                color: #fff;
                font-size: 0.9375rem;
                font-weight: 500;
                text-shadow: 0 1px 2px rgba(0,0,0,0.5);
            }
            @keyframes auth-spin {
                to { transform: rotate(360deg); }
            }
        </style>
    </head>
    <body class="text-gray-900 antialiased">
        <div class="auth-page flex items-center justify-center p-4 sm:p-6">
            <div class="w-full max-w-4xl">
                <div class="auth-card overflow-hidden flex flex-col md:flex-row min-h-[420px]">
                    {{-- Leva kolona: Logo --}}
                    <div class="md:w-2/5 flex items-center justify-center p-8 md:p-12 bg-gray-50">
                        <a href="/" class="block w-full max-w-sm">
                            <img src="{{ asset('admin-default/assets/img/logo.png') }}" alt="{{ config('app.name') }}" class="w-full h-auto max-h-[280px] object-contain">
                        </a>
                    </div>
                    {{-- Desna kolona: Forma --}}
                    <div class="md:w-3/5 flex flex-col justify-center px-8 py-10 md:px-12 md:py-12">
                        {{ $slot }}
                    </div>
                </div>

                <p class="mt-6 text-center text-xs text-gray-400">
                    &copy; {{ date('Y') }} {{ config('app.name') }}
                </p>
            </div>
        </div>

        @stack('scripts')
    </body>
</html>
