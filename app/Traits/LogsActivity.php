<?php

namespace App\Traits;

use Spatie\Activitylog\Traits\LogsActivity as SpatieLogsActivity;
use Spatie\Activitylog\LogOptions;
use App\Activity\LogNames;

/**
 * LogsActivity - Trait za automatsko logovanje
 * 
 * @package App\Traits
 */
trait LogsActivity
{
    use SpatieLogsActivity;

    /**
     * Configure activity log
     * 
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly($this->getLoggableAttributes())
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName($this->getLogName());
    }

    /**
     * Get loggable attributes
     * 
     * @return array
     */
    protected function getLoggableAttributes(): array
    {
        return $this->fillable ?? [];
    }

    /**
     * Get log name
     * 
     * @return string
     */
    protected function getLogName(): string
    {
        // Determine log name based on model
        $modelName = class_basename($this);
        
        $logNameMap = [
            'Product' => LogNames::CATALOG,
            'Category' => LogNames::CATALOG,
            'Brand' => LogNames::CATALOG,
            'Order' => LogNames::ORDERS,
            'OrderItem' => LogNames::ORDERS,
            'Page' => LogNames::CMS,
            'Customer' => LogNames::CUSTOMER,
            'Plugin' => LogNames::PLUGINS,
            'Review' => LogNames::REVIEWS,
            'MediaItem' => LogNames::MEDIA,
        ];

        return $logNameMap[$modelName] ?? LogNames::SYSTEM;
    }
}
