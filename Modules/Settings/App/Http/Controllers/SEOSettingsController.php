<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Settings\App\Http\Requests\UpdateSEOSettingsRequest;
use Modules\Settings\App\Services\SEOSettingsService;

class SEOSettingsController extends Controller
{
    public function __construct(
        protected SEOSettingsService $service
    ) {}

    public function index(): View
    {
        $settings = $this->service->getSettings();
        return view('settings::seo.index', compact('settings'));
    }

    public function update(UpdateSEOSettingsRequest $request): RedirectResponse
    {
        $this->service->update($request->validated());
        return redirect()->back()->with('success', __('settings::settings.updated'));
    }
}
