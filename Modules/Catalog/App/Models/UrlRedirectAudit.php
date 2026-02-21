<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;

class UrlRedirectAudit extends Model
{
    protected $table = 'url_redirect_audit';

    public $timestamps = false;

    protected $fillable = [
        'store_id',
        'request_path',
        'target_path',
        'entity_type',
        'entity_id',
        'user_id',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
