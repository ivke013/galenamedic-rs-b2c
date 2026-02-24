<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * AttributeValue Model
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Predefined values for select-type attributes
 * - Translatable content (JSON strukture po jeziku)
 * - ActivityLog ready (spatie/laravel-activitylog)
 * - Primeri: za Attribute "boja" -> AttributeValue "crvena", "plava", "zelena"
 * 
 * @package Modules\Catalog\App\Models
 */
class AttributeValue extends Model
{
    use LogsActivity;

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'attribute_id',
        'value',
        'sort_order',
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'attribute_id' => 'integer',
        'sort_order' => 'integer',
    ];

    /**
     * Configure activity log options
     * 
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['attribute_id', 'value', 'sort_order'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(\App\Activity\LogNames::CATALOG)
            ->setDescriptionForEvent(function(string $eventName) {
                $attributeName = $this->attribute ? $this->attribute->getName() : 'Unknown Attribute';
                $valueName = $this->getValue() ?? 'Unknown Value';
                
                switch($eventName) {
                    case 'created':
                        return "Attribute value '{$valueName}' added to attribute '{$attributeName}'";
                    case 'updated':
                        return "Attribute value '{$valueName}' updated for attribute '{$attributeName}'";
                    case 'deleted':
                        return "Attribute value '{$valueName}' deleted from attribute '{$attributeName}'";
                    default:
                        return "Attribute value {$eventName}: '{$valueName}' for attribute '{$attributeName}'";
                }
            });
    }

    /**
     * Get the attribute that owns the value
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function attribute()
    {
        return $this->belongsTo(Attribute::class);
    }

    /**
     * Dependencies where this value is the parent (child values valid when this is selected)
     */
    public function childDependencies()
    {
        return $this->hasMany(AttributeValueDependency::class, 'parent_value_id');
    }

    /**
     * Dependencies where this value is the child
     */
    public function parentDependencies()
    {
        return $this->hasMany(AttributeValueDependency::class, 'child_value_id');
    }

    public function getValue(): ?string
    {
        return $this->value;
    }
}
