<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;

class CategoryCustomAttribute extends Model
{
    protected $table = 'category_custom_attributes';

    protected $fillable = ['category_id', 'attribute_code', 'value'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
