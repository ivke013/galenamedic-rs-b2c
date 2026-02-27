<?php

namespace Modules\Cms\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageRevision extends Model
{
    public $timestamps = false;

    protected $table = 'cms_page_revisions';

    protected $fillable = ['cms_page_id', 'data_json', 'created_by', 'created_at'];

    protected $casts = [
        'data_json' => 'array',
        'created_at' => 'datetime',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'cms_page_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(\Modules\UserManager\App\Models\User::class, 'created_by');
    }
}
