<?php

namespace App\Events\Customer;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * CustomerDeleted Event
 * 
 * Emituje se kada se customer obriše
 * 
 * @package App\Events\Customer
 */
class CustomerDeleted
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
