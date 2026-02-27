<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Modules\UserManager\App\Models\User;
use Modules\Customer\App\Models\Customer;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ];

        if (config('customer.require_terms', true)) {
            $rules['terms'] = ['accepted'];
        }

        $request->validate($rules);

        $user = User::create([
            'name' => trim($request->first_name . ' ' . $request->last_name),
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $store = function_exists('currentStore') ? currentStore() : null;
        $locale = config('app.fallback_locale', 'en');

        Customer::create([
            'store_id' => $store?->id,
            'user_id' => $user->id,
            'email' => $user->email,
            'first_name' => [$locale => $request->first_name],
            'last_name' => [$locale => $request->last_name],
            'status' => 'active',
        ]);

        event(new Registered($user));

        Auth::login($user);

        activity()
            ->causedBy($user)
            ->useLog('auth')
            ->log('registered');

        if (config('customer.require_email_confirmation', true)) {
            return redirect()->route('verification.notice')
                ->with('status', __('customer::customer.registration_success'));
        }

        return redirect()->route('account.index')
            ->with('status', __('customer::customer.registration_success_verified'));
    }
}
