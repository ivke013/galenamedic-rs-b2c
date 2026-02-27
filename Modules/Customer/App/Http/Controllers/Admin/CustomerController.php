<?php

namespace Modules\Customer\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Modules\Customer\App\Models\Customer;
use Modules\Customer\App\Models\CustomerGroup;
use Modules\Customer\App\Services\CustomerService;
use Modules\Customer\App\Http\Requests\StoreCustomerRequest;
use Modules\Customer\App\Http\Requests\UpdateCustomerRequest;
use Modules\Store\App\Models\Store;
use Modules\Core\App\Entities\Country;

class CustomerController extends Controller
{
    public function __construct(
        protected CustomerService $customerService
    ) {}

    /**
     * Display a listing of customers.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Customer::class);

        $query = Customer::query()->with(['user', 'store', 'customerGroup', 'countryRelation']);

        if ($request->filled('id_from')) {
            $query->where('id', '>=', (int) $request->id_from);
        }
        if ($request->filled('id_to')) {
            $query->where('id', '<=', (int) $request->id_to);
        }
        if ($request->filled('customer_since_from')) {
            $query->whereDate('created_at', '>=', $request->customer_since_from);
        }
        if ($request->filled('customer_since_to')) {
            $query->whereDate('created_at', '<=', $request->customer_since_to);
        }
        if ($request->filled('date_of_birth_from')) {
            $query->whereDate('date_of_birth', '>=', $request->date_of_birth_from);
        }
        if ($request->filled('date_of_birth_to')) {
            $query->whereDate('date_of_birth', '<=', $request->date_of_birth_to);
        }
        if ($request->filled('name')) {
            $term = '%' . $request->name . '%';
            $query->where(function ($q) use ($term) {
                $q->where('email', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('first_name->en', 'like', $term)
                    ->orWhere('first_name->sr', 'like', $term)
                    ->orWhere('last_name->en', 'like', $term)
                    ->orWhere('last_name->sr', 'like', $term);
            });
        }
        if ($request->filled('email')) {
            $query->where('email', 'like', '%' . $request->email . '%');
        }
        if ($request->filled('customer_group_id')) {
            $query->where('customer_group_id', $request->customer_group_id);
        }
        if ($request->filled('phone')) {
            $query->where('phone', 'like', '%' . $request->phone . '%');
        }
        if ($request->filled('zip')) {
            $query->where('zip', 'like', '%' . $request->zip . '%');
        }
        if ($request->filled('country')) {
            $query->where('country', $request->country);
        }
        if ($request->filled('state')) {
            $query->where('state', 'like', '%' . $request->state . '%');
        }
        if ($request->has('website') && $request->website !== '') {
            if ($request->website === '1') {
                $query->whereNotNull('website')->where('website', '!=', '');
            } elseif ($request->website === '0') {
                $query->where(function ($q) {
                    $q->whereNull('website')->orWhere('website', '');
                });
            }
        }
        if ($request->filled('gender')) {
            $query->where('gender', $request->gender);
        }
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $perPage = max(5, min(100, (int) ($request->per_page ?? 15)));
        $customers = $query->orderByDesc('created_at')->paginate($perPage)->withQueryString();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        $customerGroups = CustomerGroup::query()->orderBy('name')->get();
        $countries = class_exists(Country::class) ? Country::active()->sorted()->get() : collect();

        $filterKeys = ['id_from', 'id_to', 'customer_since_from', 'customer_since_to', 'date_of_birth_from', 'date_of_birth_to', 'name', 'email', 'customer_group_id', 'phone', 'zip', 'country', 'state', 'website', 'gender', 'store_id', 'status', 'per_page'];

        return view('customer::admin.customers.index', [
            'customers' => $customers,
            'stores' => $stores,
            'customerGroups' => $customerGroups,
            'countries' => $countries,
            'filters' => $request->only($filterKeys),
        ]);
    }

    /**
     * Search customers (JSON API for order form).
     */
    public function search(Request $request): JsonResponse
    {
        $q = $request->input('q', '');
        $query = Customer::query()->with('customerGroup');
        if ($q !== '') {
            $term = '%' . $q . '%';
            $query->where(function ($qb) use ($term) {
                $qb->where('email', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('first_name->en', 'like', $term)
                    ->orWhere('first_name->sr', 'like', $term)
                    ->orWhere('last_name->en', 'like', $term)
                    ->orWhere('last_name->sr', 'like', $term);
            });
        }
        $customers = $query->orderBy('email')->limit(50)->get();
        $locale = config('app.fallback_locale', 'en');
        $data = $customers->map(function ($c) use ($locale) {
            $firstName = is_array($c->first_name ?? null) ? ($c->first_name[$locale] ?? $c->first_name['en'] ?? '') : (string)($c->first_name ?? '');
            $lastName = is_array($c->last_name ?? null) ? ($c->last_name[$locale] ?? $c->last_name['en'] ?? '') : (string)($c->last_name ?? '');
            $billing = $c->billing_address ?? [];
            $street = is_array($billing) ? ($billing['street'] ?? implode(', ', array_filter($billing))) : (string)$billing;
            return [
                'id' => $c->id,
                'email' => $c->email,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'name' => trim($firstName . ' ' . $lastName) ?: $c->email,
                'phone' => $c->phone ?? '',
                'address' => $street ?: ($c->zip ?? '') . ' ' . ($c->state ?? '') . ' ' . ($c->country ?? ''),
            ];
        });
        return response()->json($data->values()->all());
    }

    /**
     * Get customer details as JSON (for order form).
     */
    public function showJson(Customer $customer): JsonResponse
    {
        $this->authorize('view', $customer);
        $locale = config('app.fallback_locale', 'en');
        $firstName = is_array($customer->first_name ?? null) ? ($customer->first_name[$locale] ?? $customer->first_name['en'] ?? '') : (string)($customer->first_name ?? '');
        $lastName = is_array($customer->last_name ?? null) ? ($customer->last_name[$locale] ?? $customer->last_name['en'] ?? '') : (string)($customer->last_name ?? '');
        $billing = $customer->billing_address ?? [];
        $shipping = $customer->shipping_address ?? $billing;
        return response()->json([
            'id' => $customer->id,
            'email' => $customer->email,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'name' => trim($firstName . ' ' . $lastName) ?: $customer->email,
            'phone' => $customer->phone ?? '',
            'billing_address' => is_array($billing) ? $billing : [],
            'shipping_address' => is_array($shipping) ? $shipping : [],
        ]);
    }

    /**
     * Show the form for creating a new customer.
     */
    public function create(): View
    {
        $this->authorize('create', Customer::class);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        $customerGroups = CustomerGroup::query()->orderBy('name')->get();
        $countries = class_exists(Country::class) ? Country::active()->sorted()->get() : collect();
        return view('customer::admin.customers.create', ['stores' => $stores, 'customerGroups' => $customerGroups, 'countries' => $countries]);
    }

    /**
     * Store a newly created customer.
     */
    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $this->authorize('create', Customer::class);

        $data = $this->normalizeCustomerData($request->validated());
        $customer = $this->customerService->create($data);

        return redirect()->route('customers.admin.show', $customer)
            ->with('success', __('customer::customer.created'));
    }

    /**
     * Quick store customer from order form modal (returns JSON).
     */
    public function quickStore(Request $request): JsonResponse
    {
        $this->authorize('create', Customer::class);

        $validated = $request->validate([
            'email' => 'required|email',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:255',
            'company' => 'nullable|string|max:255',
            'store_id' => 'nullable|exists:stores,id',
            'street' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'zip' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:10',
            'state' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $storeId = $validated['store_id'] ?? Store::query()->where('is_active', true)->value('id');
        $groupId = CustomerGroup::query()->where('code', 'general')->value('id')
            ?? CustomerGroup::query()->value('id');

        $billingAddress = null;
        if (!empty($validated['street']) || !empty($validated['city']) || !empty($validated['zip'])) {
            $billingAddress = [
                'first_name' => $validated['first_name'] ?? '',
                'last_name' => $validated['last_name'] ?? '',
                'company' => $validated['company'] ?? '',
                'street' => $validated['street'] ?? '',
                'city' => $validated['city'] ?? '',
                'zip' => $validated['zip'] ?? '',
                'country' => $validated['country'] ?? '',
                'state' => $validated['state'] ?? '',
                'phone' => $validated['phone'] ?? '',
            ];
        }

        $data = $this->normalizeCustomerData(array_merge($validated, [
            'store_id' => $storeId,
            'customer_group_id' => $groupId,
            'status' => 'active',
            'billing_address' => $billingAddress ?? ($validated['billing_address'] ?? null),
        ]));
        $customer = $this->customerService->create($data);

        $locale = config('app.fallback_locale', 'en');
        $firstName = is_array($customer->first_name ?? null) ? ($customer->first_name[$locale] ?? '') : (string)($customer->first_name ?? '');
        $lastName = is_array($customer->last_name ?? null) ? ($customer->last_name[$locale] ?? '') : (string)($customer->last_name ?? '');
        $billing = is_array($customer->billing_address ?? null) ? $customer->billing_address : [];
        $addrStr = trim(($billing['street'] ?? '') . ', ' . ($billing['city'] ?? '') . ' ' . ($billing['zip'] ?? '')) ?: '';
        return response()->json([
            'success' => true,
            'customer' => [
                'id' => $customer->id,
                'email' => $customer->email,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'name' => trim($firstName . ' ' . $lastName) ?: $customer->email,
                'phone' => $customer->phone ?? '',
                'address' => $addrStr,
                'billing_address' => $billing,
                'shipping_address' => is_array($customer->shipping_address ?? null) ? $customer->shipping_address : $billing,
            ],
        ]);
    }

    /**
     * Display the specified customer.
     */
    public function show(Customer $customer): View
    {
        $this->authorize('view', $customer);
        $customer->load(['user', 'store', 'orders', 'customerGroup', 'countryRelation']);
        return view('customer::admin.customers.show', ['customer' => $customer]);
    }

    /**
     * Show the form for editing the specified customer.
     */
    public function edit(Customer $customer): View
    {
        $this->authorize('update', $customer);
        $customer->load(['user', 'store', 'customerGroup']);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        $customerGroups = CustomerGroup::query()->orderBy('name')->get();
        $countries = class_exists(Country::class) ? Country::active()->sorted()->get() : collect();
        return view('customer::admin.customers.edit', ['customer' => $customer, 'stores' => $stores, 'customerGroups' => $customerGroups, 'countries' => $countries]);
    }

    /**
     * Update the specified customer.
     */
    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $this->authorize('update', $customer);
        $data = $this->normalizeCustomerData($request->validated());
        $this->customerService->update($customer, $data);
        return redirect()->route('customers.admin.show', $customer)
            ->with('success', __('customer::customer.updated'));
    }

    /**
     * Remove the specified customer.
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        $this->authorize('delete', $customer);
        $this->customerService->delete($customer);
        return redirect()->route('customers.admin.index')
            ->with('success', __('customer::customer.deleted'));
    }

    /**
     * Normalize form data: convert plain first_name/last_name strings to JSON.
     */
    protected function normalizeCustomerData(array $data): array
    {
        $locale = config('app.fallback_locale', 'en');
        if (isset($data['first_name'])) {
            if (!is_array($data['first_name'])) {
                $data['first_name'] = $data['first_name'] ? [$locale => (string) $data['first_name']] : null;
            }
        }
        if (isset($data['last_name'])) {
            if (!is_array($data['last_name'])) {
                $data['last_name'] = $data['last_name'] ? [$locale => (string) $data['last_name']] : null;
            }
        }
        if (array_key_exists('email_verified', $data)) {
            $data['email_verified_at'] = ($data['email_verified'] ?? null) == '1' ? now() : null;
            unset($data['email_verified']);
        }
        return $data;
    }
}
