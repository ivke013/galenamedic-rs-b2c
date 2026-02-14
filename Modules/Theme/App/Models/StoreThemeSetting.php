<?php

namespace Modules\Theme\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Store\App\Models\Store;

class StoreThemeSetting extends Model
{
    protected $table = 'store_theme_settings';

    protected $fillable = ['store_id', 'theme', 'settings'];

    protected $casts = [
        'settings' => 'array',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
