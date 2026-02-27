<?php

namespace Modules\Cms\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Cms\App\Http\Requests\StoreMediaRequest;
use Modules\Cms\App\Models\Media;
use Modules\Cms\App\Models\MediaFolder;
use Modules\Cms\App\Services\MediaService;
use Modules\Store\App\Models\Store;

class MediaController extends Controller
{
    public function __construct(
        protected MediaService $mediaService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('cms.media.view');

        $query = Media::query()->with(['folder', 'store']);
        if ($request->filled('folder_id')) {
            $query->where('folder_id', $request->folder_id);
        }
        if ($request->filled('store_id')) {
            $query->where(fn ($q) => $q->where('store_id', $request->store_id)->orWhereNull('store_id'));
        }
        $media = $query->orderByDesc('created_at')->paginate(24)->withQueryString();
        $folders = MediaFolder::query()->whereNull('parent_id')->orderBy('name')->get();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('cms::admin.media.index', [
            'media' => $media,
            'folders' => $folders,
            'stores' => $stores,
            'filters' => $request->only(['folder_id', 'store_id']),
        ]);
    }

    public function upload(StoreMediaRequest $request): RedirectResponse|JsonResponse
    {
        $file = $request->file('file');
        $media = $this->mediaService->upload($file, $request->only(['folder_id', 'store_id', 'alt', 'title', 'tags']));

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('cms::cms.media_uploaded'),
                'id' => $media->id,
                'url' => $media->url,
                'thumbnail_url' => $media->thumbnail_url ?? $media->url,
            ]);
        }

        return redirect()->back()->with('success', __('cms::cms.media_uploaded'));
    }

    public function destroy(Request $request, Media $media): RedirectResponse|JsonResponse
    {
        $this->authorize('cms.media.delete');
        $this->mediaService->delete($media);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => __('cms::cms.media_deleted')]);
        }

        return redirect()->back()->with('success', __('cms::cms.media_deleted'));
    }
}
