<?php

namespace App\Events\Reviews;

use Modules\Reviews\App\Models\Review;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * ReviewUpdated Event
 * 
 * Emituje se kada se review ažurira
 * 
 * @package App\Events\Reviews
 */
class ReviewUpdated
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
