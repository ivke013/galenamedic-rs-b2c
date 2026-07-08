<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Settings\App\Http\Requests\UpdateContactSettingsRequest;
use Modules\Settings\App\Services\ContactSettingsService;

class ContactSettingsController extends Controller
{
    public function __construct(
        protected ContactSettingsService $service
    ) {}

    public function index(): View
    {
        $settings = $this->service->getSettings();

        return view('settings::contact.index', compact('settings'));
    }

    public function update(UpdateContactSettingsRequest $request): RedirectResponse
    {
        $this->service->update($request->validated());

        return redirect()->back()->with('success', __('settings::settings.updated'));
    }
}
