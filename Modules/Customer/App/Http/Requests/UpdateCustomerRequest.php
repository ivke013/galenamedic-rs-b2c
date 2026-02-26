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
        return $this->user()?->can('customers.manage') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     * 
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => 'nullable|exists:users,id',
            'store_id' => 'required|exists:stores,id',
            'email' => 'required|email',
            'phone' => 'nullable|string|max:255',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'company' => 'nullable|string|max:255',
            'tax_id' => 'nullable|string|max:255',
            'billing_address' => 'nullable|array',
            'shipping_address' => 'nullable|array',
            'notes' => 'nullable|string',
            'status' => 'nullable|in:active,inactive,blocked',
            'customer_group_id' => 'required|exists:customer_groups,id',
            'zip' => 'nullable|string|max:20',
            'country' => ['nullable', \Illuminate\Validation\Rule::exists('countries', 'code')],
            'state' => 'nullable|string|max:100',
            'website' => 'nullable|string|max:255',
            'email_verified' => 'nullable|in:0,1',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
        ];
    }
}
