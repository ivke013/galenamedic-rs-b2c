<?php

namespace Modules\Customer\App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerGroup extends Model
{
    protected $fillable = ['name', 'code'];

    public function customers()
    {
        return $this->hasMany(Customer::class, 'customer_group_id');
    }
}
