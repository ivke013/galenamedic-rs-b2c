<?php

namespace Modules\Cms\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Redirect extends Model
{
    public const REDIRECT_301 = 301;
    public const REDIRECT_302 = 302;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    protected $table = 'cms_redirects';

    protected $fillable = [
        'store_id',
        'source_path',
        'target_url',
        'redirect_type',
        'status',
        'hits',
    ];

    protected $casts = [
        'hits' => 'integer',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(\Modules\Store\App\Models\Store::class, 'store_id');
    }

    public function incrementHits(): void
    {
        $this->increment('hits');
    }
}
