<?php

namespace App\Events\Media;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * MediaUploaded Event
 * 
 * Emituje se kada se media fajl upload-uje
 * 
 * @package App\Events\Media
 */
class MediaUploaded
{
    use Dispatchable, SerializesModels;

    /**
     * Media ID
     * 
     * @var int
     */
    public int $mediaId;

    /**
     * File path
     * 
     * @var string
     */
    public string $path;

    /**
     * File name
     * 
     * @var string
     */
    public string $fileName;

    /**
     * File size
     * 
     * @var int
     */
    public int $fileSize;

    /**
     * MIME type
     * 
     * @var string
     */
    public string $mimeType;

    /**
     * Create a new event instance.
     * 
     * @param int $mediaId Media ID
     * @param string $path File path
     * @param string $fileName File name
     * @param int $fileSize File size
     * @param string $mimeType MIME type
     */
    public function __construct(int $mediaId, string $path, string $fileName, int $fileSize, string $mimeType)
    {
        $this->mediaId = $mediaId;
        $this->path = $path;
        $this->fileName = $fileName;
        $this->fileSize = $fileSize;
        $this->mimeType = $mimeType;
    }
}
