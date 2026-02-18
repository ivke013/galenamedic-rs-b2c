<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * Attribute Model
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Translatable content (JSON strukture po jeziku)
 * - ActivityLog ready (spatie/laravel-activitylog)
 * - Primeri: boja, veličina, materijal, zapremina
 * 
 * @package Modules\Catalog\App\Models
 */
class Attribute extends Model
{
    use LogsActivity;

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'name', // JSON structure for translations (e.g., "boja", "veličina", "materijal", "zapremina")
        'code', // API code (space replaced with _) - for API, filters, etc.
        'type', // text, number, select, etc.
        'required', // Required field (product cannot be saved without this value)
        'system', // System attribute (Magento uses internally)
        'visible', // Visible in admin form and/or frontend
        'scope', // Scope: global, store, website
        'is_filterable', // Whether attribute can be used for filtering
        'searchable', // Participates in product search
        'default_value', // Default value if nothing is entered
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'name' => 'array',
        'required' => 'boolean',
        'system' => 'boolean',
        'visible' => 'boolean',
        'is_filterable' => 'boolean',
        'searchable' => 'boolean',
    ];

    /**
     * Configure activity log options
     * 
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'code', 'type', 'required', 'system', 'visible', 'scope', 'is_filterable', 'searchable', 'default_value'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(\App\Activity\LogNames::CATALOG)
            ->setDescriptionForEvent(function(string $eventName) {
                $name = $this->getName() ?? 'Unknown';
                switch($eventName) {
                    case 'created':
                        return 'Attribute created: ' . $name;
                    case 'updated':
                        return 'Attribute updated: ' . $name;
                    case 'deleted':
                        return 'Attribute deleted: ' . $name;
                    default:
                        return "Attribute {$eventName}: " . $name;
                }
            });
    }

    /**
     * Get the attribute values for the attribute
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function values()
    {
        return $this->hasMany(AttributeValue::class)->orderBy('sort_order');
    }

    /**
     * Get the products for the attribute
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_attribute')
            ->withPivot('value')
            ->withTimestamps();
    }

    /**
     * Get translatable name for current locale
     * 
     * @param string|null $locale Locale code (default: current locale)
     * @return string|null
     */
    public function getName(?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        return $this->name[$locale] ?? $this->name[config('app.fallback_locale', 'en')] ?? null;
    }
}
