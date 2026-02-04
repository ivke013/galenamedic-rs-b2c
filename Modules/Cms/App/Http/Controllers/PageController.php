<?php

namespace Modules\Cms\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Cms\App\Models\Page;
use Modules\Cms\App\Services\PageService;

/**
 * PageController - Page management
 * 
 * @package Modules\Cms\App\Http\Controllers
 */
class PageController extends Controller
{
    /**
     * PageService instance
     * 
     * @var PageService
     */
    protected PageService $pageService;

    /**
     * PageController constructor
     * 
     * @param PageService $pageService
     */
    public function __construct(PageService $pageService)
    {
        $this->pageService = $pageService;
    }

    /**
     * Display a listing of pages
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $pages = Page::paginate(20);
        return view('cms::pages.index', compact('pages'));
    }

    /**
     * Show the form for creating a new page
     * 
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('cms::pages.create');
    }

    /**
     * Store a newly created page
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        // TODO: Add form request validation
        $page = $this->pageService->create($request->all());
        return redirect()->route('cms.pages.index');
    }

    /**
     * Display the specified page
     * 
     * @param Page $page Page instance
     * @return \Illuminate\View\View
     */
    public function show(Page $page)
    {
        return view('cms::pages.show', compact('page'));
    }

    /**
     * Show the form for editing the specified page
     * 
     * @param Page $page Page instance
     * @return \Illuminate\View\View
     */
    public function edit(Page $page)
    {
        return view('cms::pages.edit', compact('page'));
    }

    /**
     * Update the specified page
     * 
     * @param Request $request
     * @param Page $page Page instance
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, Page $page)
    {
        // TODO: Add form request validation
        $this->pageService->update($page, $request->all());
        return redirect()->route('cms.pages.index');
    }

    /**
     * Remove the specified page
     * 
     * @param Page $page Page instance
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Page $page)
    {
        $this->pageService->delete($page);
        return redirect()->route('cms.pages.index');
    }
}
