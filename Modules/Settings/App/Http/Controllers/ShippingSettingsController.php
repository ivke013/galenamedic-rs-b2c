<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Settings\App\Http\Requests\UpdateShippingSettingsRequest;
use Modules\Settings\App\Services\ShippingSettingsService;

class ShippingSettingsController extends Controller
{
    public function __construct(
        protected ShippingSettingsService $service
    ) {}

    public function index(): View
    {
        $settings = $this->service->getSettings();
        return view('settings::shipping.index', compact('settings'));
    }

    public function update(UpdateShippingSettingsRequest $request): RedirectResponse
    {
        $this->service->update($request->validated());
        return redirect()->back()->with('success', __('settings::settings.updated'));
    }
}
