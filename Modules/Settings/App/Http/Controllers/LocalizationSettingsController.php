<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Settings\App\Http\Requests\UpdateLocalizationSettingsRequest;
use Modules\Settings\App\Services\LocalizationSettingsService;

class LocalizationSettingsController extends Controller
{
    public function __construct(
        protected LocalizationSettingsService $service
    ) {}

    public function index(): View
    {
        $settings = $this->service->getSettings();
        return view('settings::localization.index', compact('settings'));
    }

    public function update(UpdateLocalizationSettingsRequest $request): RedirectResponse
    {
        $this->service->update($request->validated());
        return redirect()->back()->with('success', __('settings::settings.updated'));
    }
}
