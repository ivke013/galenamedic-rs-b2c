<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Services\BrandService;
use Modules\Media\App\Services\MediaService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandController extends Controller
{
    public function __construct(
        protected BrandService $brandService,
        protected MediaService $mediaService
    ) {}

    protected function buildBrandsQuery(Request $request)
    {
        $query = Brand::query()->withCount('products');

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%' . $search . '%';
                $q->where('name->en', 'like', $like)
                    ->orWhere('name->sr', 'like', $like)
                    ->orWhere('slug->en', 'like', $like)
                    ->orWhere('slug->sr', 'like', $like);
            });
        }

        $status = $request->input('status', '');
        if (in_array($status, ['active', 'inactive'], true)) {
            $query->where('status', $status);
        }

        $query->orderBy('id');

        return $query;
    }

    public function suggestSlug(Request $request): JsonResponse
    {
        $name = (string) $request->query('name', '');
        $slug = \Illuminate\Support\Str::slug($name) ?: 'brand';
        $slug = $this->brandService->ensureUniqueSlugForSuggestion($slug);
        return response()->json(['slug' => $slug]);
    }

    public function checkSlug(Request $request): JsonResponse
    {
        $slug = (string) $request->query('slug', '');
        $excludeBrandId = $request->query('exclude_brand_id') ? (int) $request->query('exclude_brand_id') : null;
        $available = $this->brandService->isSlugAvailable($slug, $excludeBrandId);
        return response()->json(['available' => $available]);
    }

    public function index(Request $request): View
    {
        $perPage = (int) $request->input('per_page', 25);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 25;

        $brands = $this->buildBrandsQuery($request)
            ->paginate($perPage)
            ->withQueryString();

        return view('catalog::brands.index', [
            'brands' => $brands,
            'filters' => [
                'search' => $request->input('search', ''),
                'status' => $request->input('status', ''),
                'per_page' => $perPage,
            ],
        ]);
    }

    public function export(Request $request): Response|StreamedResponse|\Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $format = $request->input('format', 'excel');
        if (!in_array($format, ['excel', 'csv', 'json'], true)) {
            $format = 'excel';
        }

        $brands = $this->buildBrandsQuery($request)->get();
        $filename = 'brands_' . now()->format('Y-m-d_His');

        return match ($format) {
            'excel' => $this->exportExcel($brands, $filename),
            'csv' => $this->exportCsv($brands, $filename),
            'json' => $this->exportJson($brands, $filename),
        };
    }

    protected function exportExcel($brands, string $filename): \Symfony\Component\HttpFoundation\Response
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(__('catalog::catalog.brands'));

        $headers = [
            __('catalog::catalog.brand_name'),
            __('catalog::catalog.slug'),
            __('catalog::catalog.products'),
            __('catalog::catalog.enabled'),
            __('catalog::catalog.brand_website'),
        ];
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;
        foreach ($brands as $brand) {
            $sheet->fromArray([
                $brand->getName() ?? '',
                $brand->getSlug() ?? '',
                $brand->products_count ?? 0,
                ($brand->status ?? 'active') === 'active' ? __('catalog::catalog.enabled') : __('catalog::catalog.inactive'),
                $brand->website_url ?? '',
            ], null, 'A' . $row);
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'brands_export_');
        $writer->save($tempFile);

        return response()->download($tempFile, $filename . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    protected function exportCsv($brands, string $filename): StreamedResponse
    {
        $filename .= '.csv';
        return new StreamedResponse(function () use ($brands) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, [
                __('catalog::catalog.brand_name'),
                __('catalog::catalog.slug'),
                __('catalog::catalog.products'),
                __('catalog::catalog.enabled'),
                __('catalog::catalog.brand_website'),
            ]);
            foreach ($brands as $brand) {
                fputcsv($out, [
                    $brand->getName() ?? '',
                    $brand->getSlug() ?? '',
                    $brand->products_count ?? 0,
                    ($brand->status ?? 'active') === 'active' ? __('catalog::catalog.enabled') : __('catalog::catalog.inactive'),
                    $brand->website_url ?? '',
                ]);
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    protected function exportJson($brands, string $filename): Response
    {
        $data = $brands->map(fn ($b) => [
            'name' => $b->getName(),
            'slug' => $b->getSlug(),
            'products_count' => $b->products_count ?? 0,
            'status' => $b->status ?? 'active',
            'website_url' => $b->website_url,
        ])->values();

        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return response($json, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="' . $filename . '.json"',
        ]);
    }

    public function create(): View
    {
        return view('catalog::brands.create', ['brand' => new Brand()]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'website_url' => 'nullable|url|max:500',
            'image_media_id' => 'nullable|integer|exists:media,id',
            'remove_image' => 'nullable|boolean',
            'description' => 'nullable|array',
            'description.en' => 'nullable|string',
            'description.sr' => 'nullable|string',
            'meta_title' => 'nullable|array',
            'meta_title.en' => 'nullable|string|max:70',
            'meta_title.sr' => 'nullable|string|max:70',
            'meta_description' => 'nullable|array',
            'meta_description.en' => 'nullable|string|max:160',
            'meta_description.sr' => 'nullable|string|max:160',
            'status' => 'nullable|in:active,inactive',
        ]);

        $locale = config('app.fallback_locale', 'en');
        $validated['name'] = [$locale => $validated['name']];
        $validated['slug'] = $request->filled('slug') ? [$locale => $request->slug] : null;
        if (!empty($validated['description'])) {
            $validated['description'] = array_filter($validated['description']);
        } else {
            $validated['description'] = null;
        }
        if (!empty($validated['meta_title'])) {
            $validated['meta_title'] = array_filter($validated['meta_title']);
        } else {
            $validated['meta_title'] = null;
        }
        if (!empty($validated['meta_description'])) {
            $validated['meta_description'] = array_filter($validated['meta_description']);
        } else {
            $validated['meta_description'] = null;
        }
        $validated['status'] = $validated['status'] ?? 'active';
        $validated['website_url'] = $request->filled('website_url') ? $request->website_url : null;

        $brand = $this->brandService->create($validated);

        $this->handleBrandImage($request, $brand);

        if ($request->wantsJson()) {
            return response()->json(['id' => $brand->id, 'redirect' => route('catalog.brands.edit', $brand)]);
        }
        return redirect()->route('catalog.brands.index')->with('success', __('catalog::catalog.brand_created'));
    }

    public function show(Brand $brand): View
    {
        $brand->load(['products' => fn ($q) => $q->orderBy('id')]);
        return view('catalog::brands.show', ['brand' => $brand]);
    }

    public function edit(Brand $brand): View
    {
        return view('catalog::brands.edit', ['brand' => $brand]);
    }

    public function update(Request $request, Brand $brand): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'website_url' => 'nullable|url|max:500',
            'image_media_id' => 'nullable|integer|exists:media,id',
            'remove_image' => 'nullable|boolean',
            'description' => 'nullable|array',
            'description.en' => 'nullable|string',
            'description.sr' => 'nullable|string',
            'meta_title' => 'nullable|array',
            'meta_title.en' => 'nullable|string|max:70',
            'meta_title.sr' => 'nullable|string|max:70',
            'meta_description' => 'nullable|array',
            'meta_description.en' => 'nullable|string|max:160',
            'meta_description.sr' => 'nullable|string|max:160',
            'status' => 'nullable|in:active,inactive',
        ]);

        $locale = config('app.fallback_locale', 'en');
        $validated['name'] = [$locale => $validated['name']];
        $validated['slug'] = $request->filled('slug') ? [$locale => $request->slug] : null;
        $validated['description'] = !empty($validated['description']) ? array_filter($validated['description']) : null;
        $validated['meta_title'] = !empty($validated['meta_title']) ? array_filter($validated['meta_title']) : null;
        $validated['meta_description'] = !empty($validated['meta_description']) ? array_filter($validated['meta_description']) : null;
        $validated['status'] = $validated['status'] ?? 'active';
        $validated['website_url'] = $request->filled('website_url') ? $request->website_url : null;
        $validated['create_redirect'] = $request->boolean('create_redirect', true);

        $updated = $this->brandService->update($brand, $validated);

        $this->handleBrandImage($request, $updated);

        if ($request->wantsJson()) {
            $res = ['saved' => true];
            if (!empty($updated->syncRedirectInfo)) {
                $res['redirect_created'] = true;
                $res['redirect_from'] = $updated->syncRedirectInfo['redirect_from'] ?? '';
                $res['redirect_to'] = $updated->syncRedirectInfo['redirect_to'] ?? '';
            }
            return response()->json($res);
        }
        return redirect()->route('catalog.brands.index')->with('success', __('catalog::catalog.brand_updated'));
    }

    protected function handleBrandImage(Request $request, Brand $brand): void
    {
        if ($request->boolean('remove_image')) {
            $sourceIds = $brand->getMedia('logo')
                ->map(fn ($m) => $m->getCustomProperty('source_media_id'))
                ->filter()
                ->unique()
                ->values()
                ->all();
            $brand->clearMediaCollection('logo');
            foreach ($sourceIds as $id) {
                if (!$this->mediaService->isMediaInUse((int) $id)) {
                    $this->mediaService->delete((int) $id);
                }
            }
        } elseif ($request->hasFile('logo')) {
            $brand->clearMediaCollection('logo');
            $folder = $this->mediaService->getOrCreateFolderByName('Brendovi');
            $media = $this->mediaService->uploadToGallery($request->file('logo'), null, $folder->id);
            $this->mediaService->attachMediaToModel($brand, $media->id, 'logo');
        } elseif ($request->filled('image_media_id')) {
            $mediaId = (int) $request->input('image_media_id');
            if ($mediaId) {
                $brand->clearMediaCollection('logo');
                $this->mediaService->attachMediaToModel($brand, $mediaId, 'logo');
            }
        }
    }

    public function destroy(Request $request, Brand $brand): JsonResponse|RedirectResponse
    {
        if ($brand->products()->exists()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'error' => __('catalog::catalog.brand_has_products'),
                ], 422);
            }
            return redirect()->back()->withErrors(['error' => __('catalog::catalog.brand_has_products')]);
        }

        $this->brandService->delete($brand);

        if ($request->wantsJson()) {
            return response()->json(['deleted' => true, 'redirect' => route('catalog.brands.index')]);
        }
        return redirect()->route('catalog.brands.index')->with('success', __('catalog::catalog.brand_deleted'));
    }
}
