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
        'attribute_id', // Attribute ID (foreign key)
        'value', // JSON structure for translations (e.g., "crvena", "plava", "zelena" for color attribute)
        'sort_order', // Sort order for display
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'value' => 'array',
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
     * Get translatable value for current locale
     * 
     * @param string|null $locale Locale code (default: current locale)
     * @return string|null
     */
    public function getValue(?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        return $this->value[$locale] ?? $this->value[config('app.fallback_locale', 'en')] ?? null;
    }
}
