<?php

namespace App\Events\Reviews;

use Modules\Reviews\App\Models\Review;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * ReviewCreated Event
 * 
 * Emituje se kada se review kreira
 * 
 * @package App\Events\Reviews
 */
class ReviewCreated
{
    use Dispatchable, SerializesModels;

    /**
     * Review instance
     * 
     * @var Review
     */
    public Review $review;

    /**
     * Create a new event instance.
     * 
     * @param Review $review Review instance
     */
    public function __construct(Review $review)
    {
        $this->review = $review;
    }
}
