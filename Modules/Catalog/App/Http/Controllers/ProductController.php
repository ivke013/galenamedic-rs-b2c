<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Services\ProductService;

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
     * Display a listing of products
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $products = Product::paginate(20);
        return view('catalog::products.index', compact('products'));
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
        return redirect()->route('catalog.products.index');
    }
}
