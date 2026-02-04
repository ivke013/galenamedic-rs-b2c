<?php

namespace Modules\Plugins\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * Plugin Model
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Plugin metadata storage (naziv, verzija, autor, opis, dependencies)
 * - Plugin status tracking (installed, enabled, disabled, error)
 * - ActivityLog ready (spatie/laravel-activitylog)
 * - Plugin lifecycle management
 * 
 * @package Modules\Plugins\App\Models
 */
class Plugin extends Model
{
    use LogsActivity;

    /**
     * Plugin statuses
     */
    const STATUS_INSTALLED = 'installed';
    const STATUS_ENABLED = 'enabled';
    const STATUS_DISABLED = 'disabled';
    const STATUS_ERROR = 'error';

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'name', // Plugin name (unique identifier)
        'display_name', // Human-readable name
        'version', // Plugin version
        'description', // Plugin description
        'author', // Plugin author
        'license', // License type
        'status', // installed, enabled, disabled, error
        'metadata', // JSON structure for additional metadata
        'requires', // JSON structure for dependencies (core version, other plugins)
        'provides', // JSON structure for what plugin provides (routes, views, migrations, assets)
        'path', // Path to plugin directory
        'error_message', // Error message if status is error
    ];

    /**
     * The attributes that should be cast.
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'metadata' => 'array',
        'requires' => 'array',
        'provides' => 'array',
    ];

    /**
     * Configure activity log options
     * 
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'display_name', 'version', 'status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(\App\Activity\LogNames::PLUGINS);
    }

    /**
     * Check if plugin is enabled
     * 
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->status === self::STATUS_ENABLED;
    }

    /**
     * Check if plugin is disabled
     * 
     * @return bool
     */
    public function isDisabled(): bool
    {
        return $this->status === self::STATUS_DISABLED;
    }

    /**
     * Check if plugin has error
     * 
     * @return bool
     */
    public function hasError(): bool
    {
        return $this->status === self::STATUS_ERROR;
    }

    /**
     * Get plugin dependencies
     * 
     * @return array
     */
    public function getDependencies(): array
    {
        return $this->requires ?? [];
    }

    /**
     * Check if plugin requires specific core version
     * 
     * @return string|null
     */
    public function getRequiredCoreVersion(): ?string
    {
        return $this->requires['core'] ?? null;
    }

    /**
     * Get required plugins
     * 
     * @return array
     */
    public function getRequiredPlugins(): array
    {
        return $this->requires['plugins'] ?? [];
    }
}
