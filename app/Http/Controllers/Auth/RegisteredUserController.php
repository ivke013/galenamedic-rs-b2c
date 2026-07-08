<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Modules\Customer\App\Models\Customer;
use Modules\UserManager\App\Models\User;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view()->first(['theme::auth.register', 'auth.register']);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $rules = [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ];

        if (config('customer.require_terms', true)) {
            $rules['terms'] = ['accepted'];
        }

        $request->validate($rules);

        $user = User::create([
            'name' => trim($request->first_name.' '.$request->last_name),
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

        $message = config('customer.require_email_confirmation', true)
            ? __('customer::customer.registration_success')
            : __('customer::customer.registration_success_verified');
        $redirectUrl = config('customer.require_email_confirmation', true)
            ? route('account.verify-email')
            : route('account.index');

        if ($request->wantsJson()) {
            session()->flash('status', $message);

            return response()->json(['redirect' => $redirectUrl, 'message' => $message]);
        }

        return redirect()->to($redirectUrl)->with('status', $message);
    }
}
