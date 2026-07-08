<?php

namespace App\Http\Controllers\Api\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Modules\Customer\App\Models\Customer;
use Modules\UserManager\App\Models\User;

class AuthController extends Controller
{
    /**
     * Login - returns token for API auth.
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $loginRequest = LoginRequest::createFrom($request);
        try {
            $loginRequest->authenticate();
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $e->errors(),
            ], 422);
        }

        $user = Auth::user();
        $token = $user->createToken('storefront-api')->plainTextToken;

        $customer = Customer::where('user_id', $user->id)->first();
        $store = function_exists('currentStore') ? currentStore() : null;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            ],
            'customer' => $customer ? [
                'id' => $customer->id,
                'first_name' => $customer->getFullName(),
                'email' => $customer->email,
                'store_id' => $customer->store_id,
            ] : null,
        ]);
    }

    /**
     * Register new customer.
     */
    public function register(Request $request): JsonResponse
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

        event(new \Illuminate\Auth\Events\Registered($user));

        Auth::login($user);

        $token = $user->createToken('storefront-api')->plainTextToken;
        $customer = Customer::where('user_id', $user->id)->first();

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            ],
            'customer' => $customer ? [
                'id' => $customer->id,
                'first_name' => $customer->getFullName(),
                'email' => $customer->email,
                'store_id' => $customer->store_id,
            ] : null,
        ], 201);
    }

    /**
     * Logout - revoke current token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    /**
     * Get current user.
     */
    public function user(Request $request): JsonResponse
    {
        $user = $request->user();
        $customer = Customer::where('user_id', $user->id)->first();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            ],
            'customer' => $customer ? [
                'id' => $customer->id,
                'first_name' => $customer->getFullName(),
                'email' => $customer->email,
                'store_id' => $customer->store_id,
            ] : null,
        ]);
    }
}
