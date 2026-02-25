<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductDownloadableLink;

/**
 * Ajax CRUD for product downloadable links (admin).
 */
class ProductDownloadableLinkController extends Controller
{
    public function index(Product $product): JsonResponse
    {
        if ($product->type !== Product::TYPE_DOWNLOADABLE) {
            return response()->json(['success' => false, 'message' => 'Product is not downloadable'], 400);
        }
        $links = $product->downloadableLinks()->orderBy('position')->get()->map(function ($link) {
            return [
                'id' => $link->id,
                'link_type' => $link->link_type ?? 'file',
                'label' => $link->getDisplayLabel(),
                'file_path' => $link->file_path,
                'position' => $link->position,
            ];
        });
        return response()->json(['success' => true, 'links' => $links]);
    }

    public function store(Request $request, Product $product): JsonResponse
    {
        if ($product->type !== Product::TYPE_DOWNLOADABLE) {
            return response()->json(['success' => false, 'message' => 'Product is not downloadable'], 400);
        }
        $request->validate([
            'link_type' => 'required|in:file,url',
            'label' => 'required|string|max:255',
            'file' => 'required_if:link_type,file|file|max:51200',
            'url' => ['required_if:link_type,url', 'nullable', 'string', 'max:2048', 'regex:/^https?:\/\/.+/'],
            'position' => 'nullable|integer|min:0',
        ], [
            'url.regex' => __('validation.url', [], 'The URL field must be a valid URL.'),
        ], [
            'label' => __('catalog::catalog.download_label', [], 'Label'),
            'file' => __('catalog::catalog.download_file', [], 'File'),
            'url' => __('catalog::catalog.download_url', [], 'URL'),
        ]);

        $linkType = $request->input('link_type');
        $filePath = null;
        if ($linkType === 'file') {
            if (!$request->hasFile('file')) {
                return response()->json(['success' => false, 'message' => __('catalog::catalog.download_file_required', [], 'File is required')], 422);
            }
            $file = $request->file('file');
            $path = $file->store('downloadables', 'local');
            $filePath = $path;
        } else {
            $filePath = $request->input('url');
        }

        $maxPosition = $product->downloadableLinks()->max('position') ?? -1;
        $link = ProductDownloadableLink::create([
            'product_id' => $product->id,
            'link_type' => $linkType,
            'label' => $request->input('label'),
            'title' => [app()->getLocale() => $request->input('label')],
            'file_path' => $filePath,
            'position' => (int) ($request->input('position') ?? $maxPosition + 1),
        ]);

        return response()->json([
            'success' => true,
            'message' => __('catalog::catalog.download_link_added', [], 'Link added'),
            'link' => [
                'id' => $link->id,
                'link_type' => $link->link_type,
                'label' => $link->getDisplayLabel(),
                'file_path' => $link->file_path,
                'position' => $link->position,
            ],
        ]);
    }

    public function update(Request $request, Product $product, ProductDownloadableLink $downloadable_link): JsonResponse
    {
        if ($product->type !== Product::TYPE_DOWNLOADABLE || $downloadable_link->product_id != $product->id) {
            return response()->json(['success' => false, 'message' => 'Invalid request'], 400);
        }
        $request->validate([
            'link_type' => 'sometimes|in:file,url',
            'label' => 'sometimes|string|max:255',
            'file' => 'nullable|file|max:51200',
            'url' => ['nullable', 'string', 'max:2048', 'regex:/^https?:\/\/.+/'],
            'position' => 'nullable|integer|min:0',
        ]);

        $link = $downloadable_link;
        if ($request->has('label')) {
            $link->label = $request->input('label');
            $link->title = [app()->getLocale() => $request->input('label')];
        }
        if ($request->has('position')) {
            $link->position = (int) $request->input('position');
        }
        if ($request->has('link_type')) {
            $link->link_type = $request->input('link_type');
        }
        if ($link->link_type === 'url' && $request->filled('url')) {
            $link->file_path = $request->input('url');
        }
        if ($request->hasFile('file')) {
            if ($link->isFile() && $link->file_path && Storage::disk('local')->exists($link->file_path)) {
                Storage::disk('local')->delete($link->file_path);
            }
            $path = $request->file('file')->store('downloadables', 'local');
            $link->file_path = $path;
            $link->link_type = 'file';
        }
        $link->save();

        return response()->json([
            'success' => true,
            'message' => __('catalog::catalog.download_link_updated', [], 'Link updated'),
            'link' => [
                'id' => $link->id,
                'link_type' => $link->link_type,
                'label' => $link->getDisplayLabel(),
                'file_path' => $link->file_path,
                'position' => $link->position,
            ],
        ]);
    }

    public function destroy(Product $product, ProductDownloadableLink $downloadable_link): JsonResponse
    {
        if ($product->type !== Product::TYPE_DOWNLOADABLE || $downloadable_link->product_id != $product->id) {
            return response()->json(['success' => false, 'message' => 'Invalid request'], 400);
        }
        if ($downloadable_link->isFile() && $downloadable_link->file_path && Storage::disk('local')->exists($downloadable_link->file_path)) {
            Storage::disk('local')->delete($downloadable_link->file_path);
        }
        $downloadable_link->delete();
        return response()->json(['success' => true, 'message' => __('catalog::catalog.download_link_deleted', [], 'Link deleted')]);
    }
}
