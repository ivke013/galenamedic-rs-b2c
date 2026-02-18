<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Services\ProductService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * ProductController - CRUD operations za proizvode
 * 
 * @package Modules\Catalog\App\Http\Controllers
 */
class ProductController extends Controller
{
    /**
     * ProductService instance
     * 
     * @var ProductService
     */
    protected ProductService $productService;

    /**
     * ProductController constructor
     * 
     * @param ProductService $productService
     */
    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    /**
     * Build products query with filters
     */
    protected function buildProductsQuery(Request $request)
    {
        $query = Product::query()->with(['brand', 'categories']);

        // Search filter
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%' . $search . '%';
                $q->where('sku', 'like', $like)
                    ->orWhere('name->en', 'like', $like)
                    ->orWhere('name->sr', 'like', $like)
                    ->orWhere('slug->en', 'like', $like)
                    ->orWhere('slug->sr', 'like', $like);
            });
        }

        // Status filter
        $status = $request->input('status', '');
        if (in_array($status, ['active', 'inactive', 'draft'], true)) {
            $query->where('status', $status);
        }

        // Brand filter
        $brandId = $request->input('brand_id', '');
        if ($brandId !== '') {
            $query->where('brand_id', (int) $brandId);
        }

        // Category filter
        $categoryId = $request->input('category_id', '');
        if ($categoryId !== '') {
            $query->whereHas('categories', fn ($q) => $q->where('categories.id', (int) $categoryId));
        }

        // Price range filter
        $priceFrom = $request->input('price_from', '');
        if ($priceFrom !== '') {
            $query->where('price', '>=', (int) ($priceFrom * 100));
        }
        $priceTo = $request->input('price_to', '');
        if ($priceTo !== '') {
            $query->where('price', '<=', (int) ($priceTo * 100));
        }

        // SKU filter
        $sku = trim((string) $request->input('sku', ''));
        if ($sku !== '') {
            $query->where('sku', 'like', '%' . $sku . '%');
        }

        // Sort
        $sortBy = $request->input('sort_by', 'id');
        $sortDir = $request->input('sort_dir', 'desc');
        $query->orderBy($sortBy, $sortDir);

        return $query;
    }

    /**
     * Display a listing of products
     * 
     * @return \Illuminate\View\View
     */
    public function index(Request $request): View
    {
        $perPage = (int) $request->input('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 30, 50, 100, 200], true) ? $perPage : 20;

        $products = $this->buildProductsQuery($request)
            ->paginate($perPage)
            ->withQueryString();

        $brands = Brand::where('status', 'active')->orderBy('name')->get();
        $categories = Category::orderBy('name')->get();

        // Define all available columns for the products grid
        $availableColumns = [
            ['key' => 'id', 'label' => 'ID', 'visible' => true],
            ['key' => 'thumbnail', 'label' => 'Thumbnail', 'visible' => true],
            ['key' => 'name', 'label' => 'Name', 'visible' => true],
            ['key' => 'type', 'label' => 'Type', 'visible' => true],
            ['key' => 'attribute_set', 'label' => 'Attribute Set', 'visible' => true],
            ['key' => 'sku', 'label' => 'SKU', 'visible' => true],
            ['key' => 'price', 'label' => 'Price', 'visible' => true],
            ['key' => 'quantity', 'label' => 'Quantity', 'visible' => true],
            ['key' => 'salable_quantity', 'label' => 'Salable Quantity', 'visible' => true],
            ['key' => 'visibility', 'label' => 'Visibility', 'visible' => true],
            ['key' => 'status', 'label' => 'Status', 'visible' => true],
            ['key' => 'websites', 'label' => 'Websites', 'visible' => true],
            ['key' => 'action', 'label' => 'Action', 'visible' => true],
            ['key' => 'short_description', 'label' => 'Short Description', 'visible' => false],
            ['key' => 'special_price', 'label' => 'Special Price', 'visible' => false],
            ['key' => 'special_price_from_date', 'label' => 'Special Price From Date', 'visible' => false],
            ['key' => 'special_price_to_date', 'label' => 'Special Price To Date', 'visible' => false],
            ['key' => 'cost', 'label' => 'Cost', 'visible' => false],
            ['key' => 'weight', 'label' => 'Weight', 'visible' => false],
            ['key' => 'manufacturer', 'label' => 'Manufacturer', 'visible' => false],
            ['key' => 'meta_title', 'label' => 'Meta Title', 'visible' => false],
            ['key' => 'meta_keywords', 'label' => 'Meta Keywords', 'visible' => false],
            ['key' => 'meta_description', 'label' => 'Meta Description', 'visible' => false],
            ['key' => 'new_from_date', 'label' => 'Set Product as New from Date', 'visible' => false],
            ['key' => 'new_to_date', 'label' => 'Set Product as New to Date', 'visible' => false],
            ['key' => 'new_theme', 'label' => 'New Theme', 'visible' => false],
            ['key' => 'active_from', 'label' => 'Active From', 'visible' => false],
            ['key' => 'active_to', 'label' => 'Active To', 'visible' => false],
            ['key' => 'layout', 'label' => 'Layout', 'visible' => false],
            ['key' => 'country_of_manufacture', 'label' => 'Country of Manufacture', 'visible' => false],
            ['key' => 'new_layout', 'label' => 'New Layout', 'visible' => false],
            ['key' => 'url_key', 'label' => 'URL Key', 'visible' => false],
            ['key' => 'minimum_advertised_price', 'label' => 'Minimum Advertised Price', 'visible' => false],
            ['key' => 'tax_class', 'label' => 'Tax Class', 'visible' => false],
            ['key' => 'color', 'label' => 'Color', 'visible' => false],
        ];

        // Get visible columns count
        $visibleCount = collect($availableColumns)->where('visible', true)->count();
        $totalCount = count($availableColumns);

        return view('catalog::products.index', [
            'products' => $products,
            'brands' => $brands,
            'categories' => $categories,
            'availableColumns' => $availableColumns,
            'visibleColumnsCount' => $visibleCount,
            'totalColumnsCount' => $totalCount,
            'filters' => [
                'search' => $request->input('search', ''),
                'status' => $request->input('status', ''),
                'brand_id' => $request->input('brand_id', ''),
                'category_id' => $request->input('category_id', ''),
                'price_from' => $request->input('price_from', ''),
                'price_to' => $request->input('price_to', ''),
                'sku' => $request->input('sku', ''),
                'sort_by' => $request->input('sort_by', 'id'),
                'sort_dir' => $request->input('sort_dir', 'desc'),
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * Suggest slug from product name
     */
    public function suggestSlug(Request $request): JsonResponse
    {
        $name = (string) $request->query('name', '');
        $slug = \Illuminate\Support\Str::slug($name) ?: 'product';
        $slug = $this->productService->ensureUniqueSlugForSuggestion($slug);
        return response()->json(['slug' => $slug]);
    }

    /**
     * Check if slug is available
     */
    public function checkSlug(Request $request): JsonResponse
    {
        $slug = (string) $request->query('slug', '');
        $locale = (string) $request->query('locale', app()->getLocale());
        $excludeProductId = $request->query('exclude_product_id') ? (int) $request->query('exclude_product_id') : null;
        $available = $this->productService->isSlugAvailable($slug, $locale, $excludeProductId);
        return response()->json(['available' => $available]);
    }

    /**
     * Export products
     */
    public function export(Request $request): StreamedResponse|Response
    {
        $format = $request->query('format', 'excel');
        $products = $this->buildProductsQuery($request)->get();

        if ($format === 'json') {
            $data = $products->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->getName(),
                'sku' => $p->sku,
                'price' => $p->price / 100,
                'status' => $p->status,
                'brand' => $p->brand?->getName(),
            ])->values();

            return response()->json($data);
        }

        if ($format === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="products_' . date('Y-m-d') . '.csv"',
            ];

            return response()->stream(function () use ($products) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['ID', 'Name', 'SKU', 'Price', 'Status', 'Brand']);

                foreach ($products as $product) {
                    fputcsv($file, [
                        $product->id,
                        $product->getName(),
                        $product->sku,
                        $product->price / 100,
                        $product->status,
                        $product->brand?->getName(),
                    ]);
                }

                fclose($file);
            }, 200, $headers);
        }

        // Excel
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Name');
        $sheet->setCellValue('C1', 'SKU');
        $sheet->setCellValue('D1', 'Price');
        $sheet->setCellValue('E1', 'Status');
        $sheet->setCellValue('F1', 'Brand');

        $row = 2;
        foreach ($products as $product) {
            $sheet->setCellValue('A' . $row, $product->id);
            $sheet->setCellValue('B' . $row, $product->getName());
            $sheet->setCellValue('C' . $row, $product->sku);
            $sheet->setCellValue('D' . $row, $product->price / 100);
            $sheet->setCellValue('E' . $row, $product->status);
            $sheet->setCellValue('F' . $row, $product->brand?->getName());
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'products_' . date('Y-m-d') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename);
    }

    /**
     * Show the form for creating a new product
     * 
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('catalog::products.create');
    }

    /**
     * Store a newly created product
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        // TODO: Add form request validation
        $product = $this->productService->create($request->all());
        return redirect()->route('catalog.products.index');
    }

    /**
     * Display the specified product
     * 
     * @param Product $product
     * @return \Illuminate\View\View
     */
    public function show(Product $product)
    {
        return view('catalog::products.show', compact('product'));
    }

    /**
     * Show the form for editing the specified product
     * 
     * @param Product $product
     * @return \Illuminate\View\View
     */
    public function edit(Product $product)
    {
        return view('catalog::products.edit', compact('product'));
    }

    /**
     * Update the specified product
     * 
     * @param Request $request
     * @param Product $product
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, Product $product)
    {
        // TODO: Add form request validation
        $this->productService->update($product, $request->all());
        return redirect()->route('catalog.products.index');
    }

    /**
     * Remove the specified product
     * 
     * @param Product $product
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Product $product)
    {
        $this->productService->delete($product);
        return redirect()->route('catalog.products.index')->with('success', __('catalog::catalog.product_deleted', [], 'Product deleted successfully.'));
    }

    /**
     * Mass delete products
     */
    public function massDelete(Request $request): RedirectResponse
    {
        $ids = explode(',', $request->input('ids', ''));
        $ids = array_filter(array_map('intval', $ids));

        if (empty($ids)) {
            return redirect()->route('catalog.products.index')->with('error', __('catalog::catalog.no_products_selected', [], 'No products selected.'));
        }

        Product::whereIn('id', $ids)->delete();

        return redirect()->route('catalog.products.index')->with('success', __('catalog::catalog.products_deleted', ['count' => count($ids)], count($ids) . ' products deleted successfully.'));
    }

    /**
     * Mass update product status
     */
    public function massUpdateStatus(Request $request): RedirectResponse
    {
        $ids = explode(',', $request->input('ids', ''));
        $ids = array_filter(array_map('intval', $ids));
        $status = $request->input('status', 'active');

        if (empty($ids)) {
            return redirect()->route('catalog.products.index')->with('error', __('catalog::catalog.no_products_selected', [], 'No products selected.'));
        }

        if (!in_array($status, ['active', 'inactive', 'draft'], true)) {
            return redirect()->route('catalog.products.index')->with('error', __('catalog::catalog.invalid_status', [], 'Invalid status.'));
        }

        Product::whereIn('id', $ids)->update(['status' => $status]);

        return redirect()->route('catalog.products.index')->with('success', __('catalog::catalog.products_updated', ['count' => count($ids)], count($ids) . ' products updated successfully.'));
    }
}
