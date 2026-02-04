<?php

namespace Modules\Customer\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * UpdateCustomerRequest - Form request validation za ažuriranje customer-a
 * 
 * @package Modules\Customer\App\Http\Requests
 */
class UpdateCustomerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * 
     * @return bool
     */
    public function authorize(): bool
    {
        // TODO: Add permission check
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     * 
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $customer = $this->route('customer');
        $customerId = $customer ? $customer->id : null;

        return [
            'user_id' => 'nullable|exists:users,id',
            'email' => 'required|email|unique:customers,email,' . $customerId,
            'phone' => 'nullable|string|max:255',
            'first_name' => 'nullable|array',
            'last_name' => 'nullable|array',
            'company' => 'nullable|string|max:255',
            'tax_id' => 'nullable|string|max:255',
            'billing_address' => 'nullable|array',
            'shipping_address' => 'nullable|array',
            'notes' => 'nullable|string',
            'status' => 'nullable|in:active,inactive,blocked',
        ];
    }
}
