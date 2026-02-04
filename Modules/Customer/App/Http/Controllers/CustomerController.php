<?php

namespace Modules\Customer\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Customer\App\Models\Customer;
use Modules\Customer\App\Services\CustomerService;
use Modules\Customer\App\Http\Requests\StoreCustomerRequest;
use Modules\Customer\App\Http\Requests\UpdateCustomerRequest;

/**
 * CustomerController - CRUD operations za customer management
 * 
 * @package Modules\Customer\App\Http\Controllers
 */
class CustomerController extends Controller
{
    /**
     * CustomerService instance
     * 
     * @var CustomerService
     */
    protected CustomerService $customerService;

    /**
     * CustomerController constructor
     * 
     * @param CustomerService $customerService
     */
    public function __construct(CustomerService $customerService)
    {
        $this->customerService = $customerService;
    }

    /**
     * Display a listing of customers
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $customers = Customer::with('user')->paginate(20);
        return view('customer::customers.index', compact('customers'));
    }

    /**
     * Show the form for creating a new customer
     * 
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('customer::customers.create');
    }

    /**
     * Store a newly created customer
     * 
     * @param StoreCustomerRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(StoreCustomerRequest $request)
    {
        $customer = $this->customerService->create($request->validated());
        return redirect()->route('customer.customers.index')
            ->with('success', 'Customer created successfully');
    }

    /**
     * Display the specified customer
     * 
     * @param Customer $customer
     * @return \Illuminate\View\View
     */
    public function show(Customer $customer)
    {
        $customer->load('user');
        return view('customer::customers.show', compact('customer'));
    }

    /**
     * Show the form for editing the specified customer
     * 
     * @param Customer $customer
     * @return \Illuminate\View\View
     */
    public function edit(Customer $customer)
    {
        $customer->load('user');
        return view('customer::customers.edit', compact('customer'));
    }

    /**
     * Update the specified customer
     * 
     * @param UpdateCustomerRequest $request
     * @param Customer $customer
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(UpdateCustomerRequest $request, Customer $customer)
    {
        $this->customerService->update($customer, $request->validated());
        return redirect()->route('customer.customers.index')
            ->with('success', 'Customer updated successfully');
    }

    /**
     * Remove the specified customer
     * 
     * @param Customer $customer
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Customer $customer)
    {
        $this->customerService->delete($customer);
        return redirect()->route('customer.customers.index')
            ->with('success', 'Customer deleted successfully');
    }

    /**
     * Update billing address
     * 
     * @param \Illuminate\Http\Request $request
     * @param Customer $customer
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateBillingAddress(\Illuminate\Http\Request $request, Customer $customer)
    {
        $request->validate([
            'billing_address' => 'required|array',
        ]);

        $this->customerService->updateBillingAddress($customer, $request->billing_address);
        return redirect()->back()->with('success', 'Billing address updated successfully');
    }

    /**
     * Update shipping address
     * 
     * @param \Illuminate\Http\Request $request
     * @param Customer $customer
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateShippingAddress(\Illuminate\Http\Request $request, Customer $customer)
    {
        $request->validate([
            'shipping_address' => 'required|array',
        ]);

        $this->customerService->updateShippingAddress($customer, $request->shipping_address);
        return redirect()->back()->with('success', 'Shipping address updated successfully');
    }
}
