<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * ProductDownloadableLink Model
 * 
 * Represents a downloadable link for a downloadable product
 * 
 * @package Modules\Catalog\App\Models
 */
class ProductDownloadableLink extends Model
{
    use LogsActivity;

    protected $fillable = [
        'product_id',
        'title',
        'file_path',
        'download_limit',
        'download_count',
        'is_shareable',
        'position',
    ];

    protected $casts = [
        'title' => 'array',
        'download_limit' => 'integer',
        'download_count' => 'integer',
        'is_shareable' => 'boolean',
        'position' => 'integer',
        'product_id' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['product_id', 'title', 'file_path', 'download_limit', 'is_shareable', 'position'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Get the product that owns this downloadable link
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
