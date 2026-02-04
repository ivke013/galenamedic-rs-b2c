<?php

namespace Modules\Media\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Media\App\Services\MediaService;

/**
 * MediaController - Media management
 * 
 * @package Modules\Media\App\Http\Controllers
 */
class MediaController extends Controller
{
    /**
     * MediaService instance
     * 
     * @var MediaService
     */
    protected MediaService $mediaService;

    /**
     * MediaController constructor
     * 
     * @param MediaService $mediaService
     */
    public function __construct(MediaService $mediaService)
    {
        $this->mediaService = $mediaService;
    }

    /**
     * Upload file
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file',
            'collection' => 'nullable|string',
        ]);

        $file = $request->file('file');
        $collection = $request->input('collection', 'default');

        $mediaId = $this->mediaService->upload($file, $collection);

        return response()->json([
            'success' => true,
            'media_id' => $mediaId,
        ]);
    }

    /**
     * Delete media
     * 
     * @param int $id Media ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(int $id)
    {
        $this->mediaService->delete($id);

        return response()->json([
            'success' => true,
        ]);
    }
}
