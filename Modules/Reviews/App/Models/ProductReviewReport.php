<?php

namespace Modules\Reviews\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\UserManager\App\Models\User;

class ProductReviewReport extends Model
{
    protected $table = 'product_review_reports';

    public $timestamps = false;

    public const REASON_SPAM = 'spam';
    public const REASON_OFFENSIVE = 'offensive';
    public const REASON_FAKE = 'fake';
    public const REASON_OTHER = 'other';

    protected $fillable = [
        'review_id',
        'user_id',
        'ip_address',
        'reason',
        'note',
    ];

    protected $casts = [
        'created_at' => 'datetime',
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
