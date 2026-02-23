<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVideo extends Model
{
    protected $fillable = [
        'product_id',
        'url',
        'title',
        'description',
        'preview_path',
        'position',
    ];

    protected $casts = [
        'position' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getPreviewUrlAttribute(): ?string
    {
        if (!$this->preview_path) {
            return null;
        }
        return str_starts_with($this->preview_path, 'http')
            ? $this->preview_path
            : asset('storage/' . ltrim($this->preview_path, '/'));
    }
}
