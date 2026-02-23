<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;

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

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function getPreviewUrlAttribute(): ?string
    {
        if (!$this->preview_path) {
            return null;
        }
        return asset('storage/' . ltrim($this->preview_path, '/'));
    }
}
