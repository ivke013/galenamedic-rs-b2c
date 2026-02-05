<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Settings\App\Http\Requests\UpdatePaymentSettingsRequest;
use Modules\Settings\App\Services\PaymentSettingsService;

class PaymentSettingsController extends Controller
{
    public function __construct(
        protected PaymentSettingsService $service
    ) {}

    public function index(): View
    {
        $settings = $this->service->getSettings();
        return view('settings::payments.index', compact('settings'));
    }

    public function update(UpdatePaymentSettingsRequest $request): RedirectResponse
    {
        $this->service->update($request->validated());
        return redirect()->back()->with('success', __('settings::settings.updated'));
    }
}
