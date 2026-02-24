<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Maps which child attribute values are valid for which parent attribute values.
 * Example: parent_value "Tuba" (Pakovanje) -> child_value "Crvena" (Boje)
 */
class AttributeValueDependency extends Model
{
    protected $table = 'attribute_value_dependencies';

    protected $fillable = ['parent_value_id', 'child_value_id'];

    public function parentValue(): BelongsTo
    {
        return $this->belongsTo(AttributeValue::class, 'parent_value_id');
    }

    public function childValue(): BelongsTo
    {
        return $this->belongsTo(AttributeValue::class, 'child_value_id');
    }
}
