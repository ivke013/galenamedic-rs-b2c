<?php

namespace Modules\Reviews\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\UserManager\App\Models\User;

class ProductReviewVote extends Model
{
    protected $table = 'product_review_votes';

    public $timestamps = false;

    public const VOTE_HELPFUL = 'helpful';
    public const VOTE_NOT_HELPFUL = 'not_helpful';

    protected $fillable = [
        'review_id',
        'user_id',
        'ip_address',
        'vote',
    ];

    public function review(): BelongsTo
    {
        return $this->belongsTo(ProductReview::class, 'review_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
