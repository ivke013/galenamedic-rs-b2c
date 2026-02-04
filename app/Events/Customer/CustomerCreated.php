<?php

namespace App\Events\Customer;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * CustomerCreated Event
 * 
 * Emituje se kada se customer kreira
 * 
 * @package App\Events\Customer
 */
class CustomerCreated
{
    use Dispatchable, SerializesModels;

    /**
     * Customer ID
     * 
     * @var int
     */
    public int $customerId;

    /**
     * Create a new event instance.
     * 
     * @param int $customerId Customer ID
     */
    public function __construct(int $customerId)
    {
        $this->customerId = $customerId;
    }
}
