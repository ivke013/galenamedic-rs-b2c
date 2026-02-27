@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <div class="lg:grid lg:grid-cols-12 lg:gap-8">
        <aside class="lg:col-span-4 xl:col-span-3 mb-8 lg:mb-0">
            <nav class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 sticky top-4">
                <h2 class="font-semibold text-gray-900 mb-3 px-2">
                    @if(app()->getLocale() === 'sr')
                    Moj nalog
                    @else
                    My Account
                    @endif
                </h2>
                <ul class="space-y-1">
                    <li>
                        <a href="{{ route('account.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('account.index') ? 'bg-teal-50 text-teal-700' : 'text-gray-700 hover:bg-gray-50' }}">
                            @if(app()->getLocale() === 'sr') Pregled @else Dashboard @endif
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('account.orders.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('account.orders.*') ? 'bg-teal-50 text-teal-700' : 'text-gray-700 hover:bg-gray-50' }}">
                            @if(app()->getLocale() === 'sr') Porudžbine @else Orders @endif
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('account.addresses.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('account.addresses.*') ? 'bg-teal-50 text-teal-700' : 'text-gray-700 hover:bg-gray-50' }}">
                            @if(app()->getLocale() === 'sr') Adrese @else Addresses @endif
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('account.downloads.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('account.downloads.*') ? 'bg-teal-50 text-teal-700' : 'text-gray-700 hover:bg-gray-50' }}">
                            @if(app()->getLocale() === 'sr') Preuzimanja @else Downloads @endif
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('account.profile.edit') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('account.profile.*') ? 'bg-teal-50 text-teal-700' : 'text-gray-700 hover:bg-gray-50' }}">
                            @if(app()->getLocale() === 'sr') Profil @else Profile @endif
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>
        <main class="lg:col-span-8 xl:col-span-9">
            @yield('account_content')
        </main>
    </div>
</div>
@endsection
