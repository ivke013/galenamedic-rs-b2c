<?php

namespace Modules\Cms\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Cms\App\Http\Requests\StoreBlockRequest;
use Modules\Cms\App\Http\Requests\UpdateBlockRequest;
use Modules\Cms\App\Models\Block;
use Modules\Cms\App\Services\CmsService;
use Modules\Store\App\Models\Store;

class BlockController extends Controller
{
    public function __construct(
        protected CmsService $cmsService
    ) {}

    public function list(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Block::class);

        $blocks = Block::query()
            ->where('status', Block::STATUS_ENABLED)
            ->orderBy('identifier')
            ->get(['id', 'identifier', 'title'])
            ->map(fn (Block $b) => [
                'id' => $b->id,
                'identifier' => $b->identifier,
                'title' => $b->title ?? $b->identifier,
            ]);

        return response()->json(['blocks' => $blocks]);
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Block::class);

        $query = Block::query()->with('store');
        if ($request->filled('store_id')) {
            $query->where(fn ($q) => $q->where('store_id', $request->store_id)->orWhereNull('store_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('title', 'like', "%{$s}%")
                ->orWhere('identifier', 'like', "%{$s}%"));
        }
        $blocks = $query->orderBy('identifier')->paginate(15)->withQueryString();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('cms::admin.blocks.index', [
            'blocks' => $blocks,
            'stores' => $stores,
            'filters' => $request->only(['store_id', 'status', 'search']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Block::class);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        return view('cms::admin.blocks.create', ['stores' => $stores]);
    }

    public function store(StoreBlockRequest $request): RedirectResponse
    {
        Block::create($request->validated());
        if ($request->input('create_and_new') === '1') {
            return redirect()->route('cms.admin.blocks.create')
                ->with('success', __('cms::cms.block_created'));
        }
        return redirect()->route('cms.admin.blocks.index')
            ->with('success', __('cms::cms.block_created'));
    }

    public function edit(Block $block): View
    {
        $this->authorize('update', $block);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        return view('cms::admin.blocks.edit', ['block' => $block, 'stores' => $stores]);
    }

    public function update(UpdateBlockRequest $request, Block $block): RedirectResponse
    {
        $block->update($request->validated());
        return redirect()->route('cms.admin.blocks.index')
            ->with('success', __('cms::cms.block_updated'));
    }

    public function destroy(Block $block): RedirectResponse
    {
        $this->authorize('delete', $block);
        $block->delete();
        return redirect()->route('cms.admin.blocks.index')
            ->with('success', __('cms::cms.block_deleted'));
    }

    public function checkIdentifier(Request $request): JsonResponse
    {
        $identifier = (string) $request->query('identifier', '');
        $excludeBlockId = $request->query('exclude_block_id') ? (int) $request->query('exclude_block_id') : null;

        if ($identifier === '') {
            return response()->json(['available' => true]);
        }

        $query = Block::where('identifier', $identifier);
        if ($excludeBlockId !== null) {
            $query->where('id', '!=', $excludeBlockId);
        }
        $exists = $query->exists();

        return response()->json(['available' => !$exists]);
    }
}
