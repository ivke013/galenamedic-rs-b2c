<?php

namespace Modules\Settings\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Settings\App\Http\Requests\StoreRedirectRequest;
use Modules\Settings\App\Http\Requests\UpdateRedirectRequest;
use Modules\Settings\App\Services\RedirectSettingsService;

class RedirectSettingsController extends Controller
{
    public function __construct(
        protected RedirectSettingsService $service
    ) {}

    public function index(Request $request): View
    {
        $storeId = $request->get('store_id') ? (int) $request->get('store_id') : null;
        $redirects = $this->service->getRedirects($storeId);
        $stores = $this->service->getStores();
        $filters = $request->only(['store_id']);

        return view('settings::redirects.index', compact('redirects', 'stores', 'filters'));
    }

    public function create(): View
    {
        $stores = $this->service->getStores();

        return view('settings::redirects.create', compact('stores'));
    }

    public function store(StoreRedirectRequest $request): RedirectResponse
    {
        $valid = $request->validated();
        $this->service->createRedirect(
            $valid['from_path'],
            $valid['to_path'] ?? null,
            (int) $valid['store_id'],
            (int) $valid['redirect_type']
        );

        return redirect()
            ->route('admin.settings.redirects.index', ['store_id' => $valid['store_id']])
            ->with('success', __('settings::settings.redirect_created'));
    }

    public function edit(int $id): View|RedirectResponse
    {
        $this->authorize('settings.redirects.*');
        $redirect = $this->service->getRedirect($id);
        if (!$redirect) {
            return redirect()->route('admin.settings.redirects.index')->with('error', __('settings::settings.redirect_not_found'));
        }
        $stores = $this->service->getStores();
        return view('settings::redirects.edit', compact('redirect', 'stores'));
    }

    public function update(UpdateRedirectRequest $request, int $id): RedirectResponse
    {
        $valid = $request->validated();
        if (!$this->service->updateRedirect($id, $valid['from_path'], $valid['to_path'] ?? null, (int) $valid['store_id'], (int) $valid['redirect_type'])) {
            return redirect()->back()->with('error', __('settings::settings.redirect_not_found'));
        }
        return redirect()
            ->route('admin.settings.redirects.index', ['store_id' => $valid['store_id']])
            ->with('success', __('settings::settings.redirect_updated'));
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $this->authorize('settings.redirects.*');

        if ($this->service->deleteRedirect($id)) {
            return redirect()->back()->with('success', __('settings::settings.redirect_deleted'));
        }

        return redirect()->back()->with('error', __('settings::settings.redirect_not_found'));
    }
}
