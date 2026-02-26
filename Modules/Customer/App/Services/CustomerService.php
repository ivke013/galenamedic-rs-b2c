<?php

namespace Modules\Customer\App\Services;

use Modules\Customer\App\Models\Customer;
use Modules\UserManager\App\Models\User;
use App\Events\Customer\CustomerCreated;
use App\Events\Customer\CustomerUpdated;
use App\Events\Customer\CustomerDeleted;

/**
 * CustomerService - Business logika za customer management
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Upravljanje registrovanim i guest customer-ima
 * - Emituje evente: CustomerCreated, CustomerUpdated, CustomerDeleted
 * - Translatable content handling
 * - Address management (billing/shipping)
 * 
 * @package Modules\Customer\App\Services
 */
class CustomerService
{
    /**
     * Create a new customer
     * 
     * @param array $data Customer data
     * @return Customer
     */
    public function create(array $data): Customer
    {
        // If user_id is provided, ensure user exists
        if (isset($data['user_id']) && $data['user_id'] !== null) {
            $user = User::findOrFail($data['user_id']);
            
            // Check if customer already exists for this user
            $existingCustomer = Customer::where('user_id', $user->id)->first();
            if ($existingCustomer) {
                throw new \Exception('Customer already exists for this user');
            }
        }

        $customer = Customer::create($data);

        event(new CustomerCreated($customer->id));

        return $customer;
    }

    /**
     * Update customer
     * 
     * @param Customer $customer Customer instance
     * @param array $data Customer data
     * @return Customer
     */
    public function update(Customer $customer, array $data): Customer
    {
        // If user_id is being changed, validate
        if (isset($data['user_id']) && $data['user_id'] !== $customer->user_id) {
            if ($data['user_id'] !== null) {
                $user = User::findOrFail($data['user_id']);
                
                // Check if another customer already exists for this user
                $existingCustomer = Customer::where('user_id', $user->id)
                    ->where('id', '!=', $customer->id)
                    ->first();
                if ($existingCustomer) {
                    throw new \Exception('Another customer already exists for this user');
                }
            }
        }

        $customer->update($data);

        event(new CustomerUpdated($customer->id));

        return $customer;
    }

    /**
     * Delete customer
     * 
     * @param Customer $customer Customer instance
     * @return bool
     */
    public function delete(Customer $customer): bool
    {
        $customerId = $customer->id;
        $deleted = $customer->delete();

        if ($deleted) {
            event(new CustomerDeleted($customerId));
        }

        return $deleted;
    }

    /**
     * Find or create customer from user
     * 
     * @param User $user User instance
     * @return Customer
     */
    public function findOrCreateFromUser(User $user): Customer
    {
        $customer = Customer::where('user_id', $user->id)->first();

        if (!$customer) {
            $customer = Customer::fromUser($user);
            event(new CustomerCreated($customer->id));
        }

        return $customer;
    }

    /**
     * Create guest customer
     * 
     * @param array $data Customer data
     * @return Customer
     */
    public function createGuest(array $data): Customer
    {
        $customer = Customer::createGuest($data);
        event(new CustomerCreated($customer->id));
        return $customer;
    }

    /**
     * Update billing address
     * 
     * @param Customer $customer Customer instance
     * @param array $address Billing address data
     * @return Customer
     */
    public function updateBillingAddress(Customer $customer, array $address): Customer
    {
        $customer->update(['billing_address' => $address]);
        event(new CustomerUpdated($customer->id));
        return $customer;
    }

    /**
     * Update shipping address
     * 
     * @param Customer $customer Customer instance
     * @param array $address Shipping address data
     * @return Customer
     */
    public function updateShippingAddress(Customer $customer, array $address): Customer
    {
        $customer->update(['shipping_address' => $address]);
        event(new CustomerUpdated($customer->id));
        return $customer;
    }

    /**
     * Get customer by email
     * 
     * @param string $email Email address
     * @return Customer|null
     */
    public function findByEmail(string $email): ?Customer
    {
        return Customer::where('email', $email)->first();
    }

    /**
     * Get customer by user ID
     * 
     * @param int $userId User ID
     * @return Customer|null
     */
    public function findByUserId(int $userId): ?Customer
    {
        return Customer::where('user_id', $userId)->first();
    }

    /**
     * Find or create customer from checkout/order customer snapshot data.
     *
     * @param array $customerSnapshot Customer data (email, user_id, name, phone, etc.)
     * @param int|null $storeId Optional store ID
     * @return Customer
     */
    public function findOrCreateFromCheckoutData(array $customerSnapshot, ?int $storeId = null): Customer
    {
        if (!empty($customerSnapshot['user_id'])) {
            $user = User::find($customerSnapshot['user_id']);
            if ($user) {
                return $this->findOrCreateFromUser($user);
            }
        }

        $email = $customerSnapshot['email'] ?? null;
        if (!$email) {
            return $this->createGuest($customerSnapshot);
        }

        $query = Customer::where('email', $email);
        if ($storeId !== null) {
            $query->where('store_id', $storeId);
        }
        $customer = $query->first();

        if ($customer) {
            return $customer;
        }

        return $this->createGuest(array_merge($customerSnapshot, ['store_id' => $storeId]));
    }
}
