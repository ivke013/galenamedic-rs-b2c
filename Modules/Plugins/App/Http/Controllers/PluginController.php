<?php

namespace Modules\Plugins\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Plugins\App\Models\Plugin;
use Modules\Plugins\App\Services\PluginService;
use Modules\Plugins\App\Services\PluginRegistry;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * PluginController - Plugin management (install, uninstall, enable, disable, update)
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - CRUD operations za pluginove
 * - Permission-based access (plugins.view, plugins.install, plugins.uninstall, plugins.enable, plugins.disable, plugins.update)
 * - RESTful API za plugin management
 * 
 * @package Modules\Plugins\App\Http\Controllers
 */
class PluginController extends Controller
{
    protected PluginService $pluginService;
    protected PluginRegistry $registry;

    public function __construct(PluginService $pluginService, PluginRegistry $registry)
    {
        $this->pluginService = $pluginService;
        $this->registry = $registry;
    }

    /**
     * Display a listing of plugins
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $installedPlugins = Plugin::all();
        $availablePlugins = $this->registry->discover();

        return view('plugins::index', [
            'installedPlugins' => $installedPlugins,
            'availablePlugins' => $availablePlugins,
        ]);
    }

    /**
     * Show plugin details
     * 
     * @param string $id Plugin ID
     * @return \Illuminate\View\View
     */
    public function show(string $id)
    {
        $plugin = Plugin::findOrFail($id);

        return view('plugins::show', [
            'plugin' => $plugin,
        ]);
    }

    /**
     * Install plugin
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function install(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string',
        ]);

        try {
            $plugin = $this->pluginService->install($request->input('name'));

            return response()->json([
                'success' => true,
                'message' => 'Plugin installed successfully',
                'plugin' => $plugin,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Uninstall plugin
     * 
     * @param string $id Plugin ID
     * @return JsonResponse
     */
    public function uninstall(string $id): JsonResponse
    {
        try {
            $plugin = Plugin::findOrFail($id);
            $this->pluginService->uninstall($plugin->name);

            return response()->json([
                'success' => true,
                'message' => 'Plugin uninstalled successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Enable plugin
     * 
     * @param string $id Plugin ID
     * @return JsonResponse
     */
    public function enable(string $id): JsonResponse
    {
        try {
            $plugin = Plugin::findOrFail($id);
            $plugin = $this->pluginService->enable($plugin->name);

            return response()->json([
                'success' => true,
                'message' => 'Plugin enabled successfully',
                'plugin' => $plugin,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Disable plugin
     * 
     * @param string $id Plugin ID
     * @return JsonResponse
     */
    public function disable(string $id): JsonResponse
    {
        try {
            $plugin = Plugin::findOrFail($id);
            $plugin = $this->pluginService->disable($plugin->name);

            return response()->json([
                'success' => true,
                'message' => 'Plugin disabled successfully',
                'plugin' => $plugin,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Update plugin
     * 
     * @param string $id Plugin ID
     * @return JsonResponse
     */
    public function update(string $id): JsonResponse
    {
        try {
            $plugin = Plugin::findOrFail($id);
            $plugin = $this->pluginService->update($plugin->name);

            return response()->json([
                'success' => true,
                'message' => 'Plugin updated successfully',
                'plugin' => $plugin,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Discover available plugins
     * 
     * @return JsonResponse
     */
    public function discover(): JsonResponse
    {
        $availablePlugins = $this->registry->discover();
        $installedPlugins = Plugin::pluck('name')->toArray();

        $plugins = [];
        foreach ($availablePlugins as $pluginName) {
            $metadata = $this->registry->getPluginMetadata($pluginName);
            if ($metadata) {
                $plugins[] = [
                    'name' => $pluginName,
                    'installed' => in_array($pluginName, $installedPlugins),
                    'metadata' => $metadata,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'plugins' => $plugins,
        ]);
    }
}
