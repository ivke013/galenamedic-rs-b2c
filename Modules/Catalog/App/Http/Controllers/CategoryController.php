<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Services\CategoryService;

/**
 * CategoryController - CRUD operations za kategorije
 * 
 * @package Modules\Catalog\App\Http\Controllers
 */
class CategoryController extends Controller
{
    /**
     * CategoryService instance
     * 
     * @var CategoryService
     */
    protected CategoryService $categoryService;

    /**
     * CategoryController constructor
     * 
     * @param CategoryService $categoryService
     */
    public function __construct(CategoryService $categoryService)
    {
        $this->categoryService = $categoryService;
    }

    /**
     * Display a listing of categories
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $categories = $this->categoryService->getTree();
        return view('catalog::categories.index', compact('categories'));
    }

    /**
     * Show the form for creating a new category
     * 
     * @return \Illuminate\View\View
     */
    public function create()
    {
        $categories = Category::all();
        return view('catalog::categories.create', compact('categories'));
    }

    /**
     * Store a newly created category
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        // TODO: Add form request validation
        $category = $this->categoryService->create($request->all());
        return redirect()->route('catalog.categories.index');
    }

    /**
     * Display the specified category
     * 
     * @param Category $category
     * @return \Illuminate\View\View
     */
    public function show(Category $category)
    {
        return view('catalog::categories.show', compact('category'));
    }

    /**
     * Show the form for editing the specified category
     * 
     * @param Category $category
     * @return \Illuminate\View\View
     */
    public function edit(Category $category)
    {
        $categories = Category::where('id', '!=', $category->id)->get();
        return view('catalog::categories.edit', compact('category', 'categories'));
    }

    /**
     * Update the specified category
     * 
     * @param Request $request
     * @param Category $category
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, Category $category)
    {
        // TODO: Add form request validation
        $this->categoryService->update($category, $request->all());
        return redirect()->route('catalog.categories.index');
    }

    /**
     * Remove the specified category
     * 
     * @param Category $category
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Category $category)
    {
        $this->categoryService->delete($category);
        return redirect()->route('catalog.categories.index');
    }
}
