<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;

class IgnoredDuplicateGroup extends Model
{
    protected $fillable = ['normalized_name_hash', 'normalized_name', 'ignored_by'];
}
