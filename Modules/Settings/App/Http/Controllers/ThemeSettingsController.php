<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Settings\App\Http\Requests\UpdateThemeSettingsRequest;
use Modules\Settings\App\Services\ThemeSettingsService;

class ThemeSettingsController extends Controller
{
    public function __construct(
        protected ThemeSettingsService $service
    ) {}

    public function index(): View
    {
        $settings = $this->service->getSettings();
        return view('settings::theme.index', compact('settings'));
    }

    public function update(UpdateThemeSettingsRequest $request): RedirectResponse
    {
        $this->service->update($request->validated());
        return redirect()->back()->with('success', __('settings::settings.updated'));
    }
}
