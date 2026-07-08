<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Cms\App\Models\Page;
use Modules\Settings\App\Http\Requests\UpdatePageAssignmentSettingsRequest;
use Modules\Settings\App\Services\PageAssignmentSettingsService;

class PageAssignmentSettingsController extends Controller
{
    public function __construct(
        protected PageAssignmentSettingsService $service
    ) {}

    public function index(): View
    {
        $settings = $this->service->getSettings();
        $pages = Page::orderBy('title')->get(['id', 'title', 'slug', 'status']);

        return view('settings::page-assignment.index', compact('settings', 'pages'));
    }

    public function update(UpdatePageAssignmentSettingsRequest $request): RedirectResponse
    {
        $this->service->update($request->validated());

        return redirect()->back()->with('success', __('settings::settings.updated'));
    }
}
