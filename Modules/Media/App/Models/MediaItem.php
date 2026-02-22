<?php

namespace Modules\Media\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use App\Activity\LogNames;

/**
 * MediaItem - Gallery container for unattached media (WordPress-style Media Library).
 * Each upload creates a MediaItem with one media file. Spatie Media Library handles storage.
 *
 * @package Modules\Media\App\Models
 */
class MediaItem extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity;

    protected $fillable = ['folder_id'];

    protected $casts = [
        'folder_id' => 'integer',
    ];

    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'folder_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(LogNames::MEDIA);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
    }

    public function registerMediaConversions($media = null): void
    {
        $hasImageProcessor = function_exists('imagecreatetruecolor') || extension_loaded('imagick');
        if (app()->environment('testing') || ! $hasImageProcessor) {
            return;
        }

        $this->addMediaConversion('thumb')
            ->nonQueued()
            ->width(150)
            ->height(150)
            ->sharpen(10);

        $this->addMediaConversion('preview')
            ->nonQueued()
            ->width(300)
            ->height(300)
            ->sharpen(10);
    }
}
