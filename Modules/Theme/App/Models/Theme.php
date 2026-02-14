<?php

namespace Modules\Theme\App\Models;

use Illuminate\Database\Eloquent\Model;

class Theme extends Model
{
    protected $fillable = [
        'name',
        'title',
        'version',
        'author',
        'description',
        'path',
        'thumbnail',
        'type',
    ];

    public function getFullPathAttribute(): string
    {
        return base_path('themes') . '/' . $this->path;
    }

    public function isStorefront(): bool
    {
        return $this->type === 'storefront';
    }

    public function isAdmin(): bool
    {
        return $this->type === 'admin';
    }
}
