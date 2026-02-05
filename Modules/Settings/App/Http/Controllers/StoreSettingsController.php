<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Settings\App\Http\Requests\UpdateStoreSettingsRequest;
use Modules\Settings\App\Services\StoreSettingsService;

class StoreSettingsController extends Controller
{
    public function __construct(
        protected StoreSettingsService $service
    ) {}

    public function index(): View
    {
        $settings = $this->service->getSettings();
        return view('settings::store.index', compact('settings'));
    }

    public function update(UpdateStoreSettingsRequest $request): RedirectResponse
    {
        $this->service->update($request->validated());
        return redirect()->back()->with('success', __('settings::settings.updated'));
    }
}
