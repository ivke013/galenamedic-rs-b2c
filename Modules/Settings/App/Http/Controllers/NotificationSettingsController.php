<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Settings\App\Http\Requests\UpdateNotificationSettingsRequest;
use Modules\Settings\App\Services\NotificationSettingsService;

class NotificationSettingsController extends Controller
{
    public function __construct(
        protected NotificationSettingsService $service
    ) {}

    public function index(): View
    {
        $settings = $this->service->getSettings();
        return view('settings::notifications.index', compact('settings'));
    }

    public function update(UpdateNotificationSettingsRequest $request): RedirectResponse
    {
        $this->service->update($request->validated());
        return redirect()->back()->with('success', __('settings::settings.updated'));
    }
}
