<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Customer\App\Models\Customer;
use Modules\Customer\App\Services\CustomerService;

class AccountAddressController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth']);
    }

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $customer = $this->getOrCreateCustomer($user);

        return view('account.addresses.index', ['customer' => $customer]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $customer = $this->getOrCreateCustomer($user);

        $request->validate([
            'billing_first_name' => 'nullable|string|max:100',
            'billing_last_name' => 'nullable|string|max:100',
            'billing_company' => 'nullable|string|max:200',
            'billing_street' => 'nullable|string|max:255',
            'billing_city' => 'nullable|string|max:100',
            'billing_zip' => 'nullable|string|max:20',
            'billing_country' => 'nullable|string|max:100',
            'billing_phone' => 'nullable|string|max:50',
            'shipping_first_name' => 'nullable|string|max:100',
            'shipping_last_name' => 'nullable|string|max:100',
            'shipping_company' => 'nullable|string|max:200',
            'shipping_street' => 'nullable|string|max:255',
            'shipping_city' => 'nullable|string|max:100',
            'shipping_zip' => 'nullable|string|max:20',
            'shipping_country' => 'nullable|string|max:100',
            'shipping_phone' => 'nullable|string|max:50',
        ]);

        $billing = $this->parseAddress($request->all(), 'billing_');
        $shipping = $request->boolean('same_as_billing') ? $billing : $this->parseAddress($request->all(), 'shipping_');

        $customer->update([
            'billing_address' => $billing,
            'shipping_address' => $shipping,
            'phone' => $request->billing_phone ?? $request->shipping_phone ?? $customer->phone,
        ]);

        return redirect()->route('account.addresses.index')->with('success', app()->getLocale() === 'sr' ? 'Adrese su sačuvane.' : 'Addresses saved.');
    }

    protected function getOrCreateCustomer($user): Customer
    {
        if (class_exists(CustomerService::class)) {
            return app(CustomerService::class)->findOrCreateFromUser($user);
        }
        $customer = Customer::where('user_id', $user->id)->first();
        if (!$customer) {
            $customer = Customer::fromUser($user);
        }
        return $customer;
    }

    protected function parseAddress(array $input, string $prefix): array
    {
        $street = trim((string) ($input[$prefix . 'street'] ?? ''));
        return [
            'first_name' => (string) ($input[$prefix . 'first_name'] ?? ''),
            'last_name' => (string) ($input[$prefix . 'last_name'] ?? ''),
            'company' => (string) ($input[$prefix . 'company'] ?? ''),
            'street' => $street,
            'address' => $street,
            'city' => (string) ($input[$prefix . 'city'] ?? ''),
            'zip' => (string) ($input[$prefix . 'zip'] ?? ''),
            'country' => (string) ($input[$prefix . 'country'] ?? ''),
            'phone' => (string) ($input[$prefix . 'phone'] ?? ''),
        ];
    }
}
