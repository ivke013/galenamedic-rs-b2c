<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Catalog\App\Models\Attribute;
use Modules\Catalog\App\Models\AttributeValue;

class AttributeController extends Controller
{
    public function index(Request $request): View
    {
        $perPage = (int) $request->input('per_page', 25);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 25;

        $query = Attribute::query()->withCount('values');

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where('name', 'like', $like);
        }

        $type = $request->input('type', '');
        if (in_array($type, ['text', 'number', 'select'], true)) {
            $query->where('type', $type);
        }

        $attributes = $query->orderBy('id')->paginate($perPage)->withQueryString();

        return view('catalog::attributes.index', [
            'attributes' => $attributes,
            'filters' => [
                'search' => $search,
                'type' => $type,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(): View
    {
        return view('catalog::attributes.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:255|unique:attributes,code',
            'type' => 'required|in:text,number,select',
            'required' => 'boolean',
            'system' => 'boolean',
            'visible' => 'boolean',
            'scope' => 'nullable|in:global,store,website',
            'is_filterable' => 'boolean',
            'searchable' => 'boolean',
            'default_value' => 'nullable|string|max:255',
        ]);

        // Generate code from name if not provided
        $code = $validated['code'] ?? $this->generateCodeFromName($validated['name']);

        $attribute = Attribute::create([
            'name' => $validated['name'],
            'code' => $code,
            'type' => $validated['type'],
            'required' => $request->has('required'),
            'system' => $request->has('system'),
            'visible' => $request->has('visible') ? true : ($request->has('visible') === false ? false : true),
            'scope' => $validated['scope'] ?? 'global',
            'is_filterable' => $request->has('is_filterable'),
            'searchable' => $request->has('searchable'),
            'default_value' => $validated['default_value'] ?? null,
        ]);

        if ($request->has('continue_edit')) {
            return redirect()->route('catalog.attributes.edit', $attribute)
                ->with('success', __('catalog::catalog.attribute_created'));
        }

        return redirect()->route('catalog.attributes.index')
            ->with('success', __('catalog::catalog.attribute_created'));
    }

    public function edit(Attribute $attribute): View
    {
        // Load values ordered by sort_order
        $attribute->load(['values' => function($query) {
            $query->orderBy('sort_order');
        }]);
        return view('catalog::attributes.edit', compact('attribute'));
    }

    public function update(Request $request, Attribute $attribute): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:255|unique:attributes,code,' . $attribute->id,
            'type' => 'required|in:text,number,select',
            'required' => 'boolean',
            'system' => 'boolean',
            'visible' => 'boolean',
            'scope' => 'nullable|in:global,store,website',
            'is_filterable' => 'boolean',
            'searchable' => 'boolean',
            'default_value' => 'nullable|string|max:255',
            'new_values' => 'nullable|array',
            'new_values.*.value' => 'required_with:new_values|string|max:255',
            'new_values.*.sort_order' => 'nullable|integer|min:0',
        ]);

        // Generate code from name if not provided and code is empty
        $code = $validated['code'] ?? ($attribute->code ?: $this->generateCodeFromName($validated['name']));

        $attribute->update([
            'name' => $validated['name'],
            'code' => $code,
            'type' => $validated['type'],
            'required' => $request->has('required'),
            'system' => $request->has('system'),
            'visible' => $request->has('visible') ? true : ($request->has('visible') === false ? false : $attribute->visible ?? true),
            'scope' => $validated['scope'] ?? $attribute->scope ?? 'global',
            'is_filterable' => $request->has('is_filterable'),
            'searchable' => $request->has('searchable'),
            'default_value' => $validated['default_value'] ?? null,
        ]);

        // Add new values if provided
        if ($request->has('new_values') && is_array($request->input('new_values'))) {
            foreach ($request->input('new_values') as $index => $valueData) {
                if (!empty($valueData['value'])) {
                    $newValue = AttributeValue::create([
                        'attribute_id' => $attribute->id,
                        'value' => $valueData['value'],
                        'sort_order' => $valueData['sort_order'] ?? 0,
                    ]);
                    
                    // Log value creation
                    activity()
                        ->performedOn($newValue)
                        ->withProperties([
                            'attribute_name' => $attribute->getName(),
                            'value' => $newValue->value,
                        ])
                        ->log('Attribute value added via update: ' . $newValue->value . ' to attribute: ' . $attribute->getName());
                }
            }
        }

        // Refresh attribute to load new values
        $attribute->refresh();
        $attribute->load('values');

        if ($request->has('continue_edit')) {
            return redirect()->route('catalog.attributes.edit', $attribute)
                ->with('success', __('catalog::catalog.attribute_updated'));
        }

        return redirect()->route('catalog.attributes.index')
            ->with('success', __('catalog::catalog.attribute_updated'));
    }

    public function destroy(Attribute $attribute): RedirectResponse
    {
        $attribute->delete();
        return redirect()->route('catalog.attributes.index')
            ->with('success', __('catalog::catalog.attribute_deleted'));
    }

    /**
     * Search attributes for filter dropdown (JSON).
     */
    public function search(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', ''));
        $query = Attribute::query()->orderBy('name');
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)->orWhere('code', 'like', $like);
            });
        }
        $attributes = $query->limit(100)->get(['id', 'name', 'code']);
        return response()->json([
            'data' => $attributes->map(fn ($a) => ['id' => $a->id, 'name' => $a->getName(), 'code' => $a->code ?? '']),
        ]);
    }

    /**
     * AJAX endpoint for creating attribute from modal (with optional values)
     */
    public function storeAjax(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:text,number,select',
            'is_filterable' => 'boolean',
            'values' => 'nullable|array',
            'values.*' => 'string|max:255',
        ]);

        $attribute = Attribute::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'is_filterable' => $request->has('is_filterable'),
        ]);

        $createdValues = [];
        if (!empty($validated['values'])) {
            foreach (array_values(array_filter($validated['values'])) as $sortOrder => $val) {
                $av = AttributeValue::create([
                    'attribute_id' => $attribute->id,
                    'value' => trim($val),
                    'sort_order' => $sortOrder,
                ]);
                $createdValues[] = ['id' => $av->id, 'value' => $av->value];
            }
        }

        return response()->json([
            'success' => true,
            'attribute' => [
                'id' => $attribute->id,
                'name' => $attribute->getName(),
                'values' => $createdValues,
            ],
        ]);
    }

    /**
     * Get values for attribute (AJAX)
     */
    public function getValues(Attribute $attribute): JsonResponse
    {
        $values = $attribute->values()->orderBy('sort_order')->get()->map(function ($value) {
            return [
                'id' => $value->id,
                'value' => $value->value,
                'sort_order' => $value->sort_order,
            ];
        });

        return response()->json([
            'success' => true,
            'values' => $values,
        ]);
    }

    /**
     * Add value to attribute (AJAX)
     */
    public function addValue(Request $request, Attribute $attribute): JsonResponse
    {
        $validated = $request->validate([
            'value' => 'required|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $value = AttributeValue::create([
            'attribute_id' => $attribute->id,
            'value' => $validated['value'],
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return response()->json([
            'success' => true,
            'value' => [
                'id' => $value->id,
                'value' => $value->value,
                'sort_order' => $value->sort_order,
            ],
        ]);
    }

    /**
     * Update attribute value (AJAX)
     */
    public function updateValue(Request $request, Attribute $attribute, AttributeValue $value): JsonResponse
    {
        if ($value->attribute_id !== $attribute->id) {
            return response()->json(['success' => false, 'message' => 'Value does not belong to this attribute'], 400);
        }

        $validated = $request->validate([
            'value' => 'required|string|max:255',
        ]);

        $value->update(['value' => $validated['value']]);

        return response()->json([
            'success' => true,
            'value' => [
                'id' => $value->id,
                'value' => $value->value,
                'sort_order' => $value->sort_order,
            ],
        ]);
    }

    /**
     * Reorder attribute values (AJAX)
     */
    public function reorderValues(Request $request, Attribute $attribute): JsonResponse
    {
        $validated = $request->validate([
            'values' => 'required|array',
            'values.*.id' => 'required|exists:attribute_values,id',
            'values.*.sort_order' => 'required|integer|min:0',
        ]);

        try {
            \DB::beginTransaction();
            
            foreach ($validated['values'] as $valueData) {
                $value = AttributeValue::where('id', $valueData['id'])
                    ->where('attribute_id', $attribute->id)
                    ->first();
                
                if ($value) {
                    $value->sort_order = $valueData['sort_order'];
                    $value->save();
                }
            }
            
            \DB::commit();
            
            \Log::info('Attribute values reordered', [
                'attribute_id' => $attribute->id,
                'values' => $validated['values']
            ]);

            return response()->json(['success' => true, 'message' => 'Sort order updated successfully']);
        } catch (\Exception $e) {
            \DB::rollBack();
            
            \Log::error('Error reordering attribute values: ' . $e->getMessage(), [
                'attribute_id' => $attribute->id,
                'values' => $validated['values'] ?? [],
                'exception' => $e->getTraceAsString()
            ]);
            return response()->json(['success' => false, 'message' => 'Error updating sort order: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Delete attribute value (AJAX)
     */
    public function deleteValue(Attribute $attribute, AttributeValue $value): JsonResponse
    {
        if ($value->attribute_id !== $attribute->id) {
            return response()->json(['success' => false, 'message' => 'Value does not belong to this attribute'], 400);
        }

        $value->delete();
        return response()->json(['success' => true]);
    }

    /**
     * Update attribute via AJAX
     */
    public function updateAjax(Request $request, Attribute $attribute): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:text,number,select',
            'is_filterable' => 'boolean',
            'new_values' => 'nullable|array',
            'new_values.*.en' => 'required_with:new_values|string|max:255',
            'new_values.*.sr' => 'nullable|string|max:255',
            'new_values.*.sort_order' => 'nullable|integer|min:0',
        ]);

        $attribute->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'is_filterable' => $request->has('is_filterable'),
        ]);

        // Add new values if provided
        if ($request->has('new_values') && is_array($request->input('new_values'))) {
            foreach ($request->input('new_values') as $valueData) {
                $val = $valueData['en'] ?? $valueData['value'] ?? $valueData['sr'] ?? '';
                if ($val !== '') {
                    $newValue = AttributeValue::create([
                        'attribute_id' => $attribute->id,
                        'value' => $val,
                        'sort_order' => $valueData['sort_order'] ?? 0,
                    ]);
                    
                    activity()
                        ->performedOn($newValue)
                        ->withProperties([
                            'attribute_name' => $attribute->getName(),
                            'value' => $newValue->value,
                        ])
                        ->log('Attribute value added via AJAX update: ' . $newValue->value . ' to attribute: ' . $attribute->getName());
                }
            }
        }

        $attribute->refresh();
        $attribute->load('values');

        return response()->json([
            'success' => true,
            'attribute' => [
                'id' => $attribute->id,
                'name' => $attribute->getName(),
            ],
        ]);
    }

    /**
     * Duplicate attribute
     */
    public function duplicate(Attribute $attribute): JsonResponse
    {
        $newAttribute = $attribute->replicate();
        $newAttribute->name = ($attribute->name ?? '') . ' (Copy)';
        $newAttribute->save();

        // Log duplication
        activity()
            ->performedOn($newAttribute)
            ->withProperties([
                'original_attribute_id' => $attribute->id,
                'original_attribute_name' => $attribute->getName(),
            ])
            ->log('Attribute duplicated from: ' . $attribute->getName());

        // Duplicate attribute values if they exist
        if ($attribute->type === 'select') {
            foreach ($attribute->values as $value) {
                $newValue = AttributeValue::create([
                    'attribute_id' => $newAttribute->id,
                    'value' => $value->value,
                    'sort_order' => $value->sort_order,
                ]);

                // Log value duplication
                activity()
                    ->performedOn($newValue)
                    ->withProperties([
                        'original_value_id' => $value->id,
                        'attribute_name' => $newAttribute->getName(),
                    ])
                    ->log('Attribute value duplicated: ' . $newValue->value);
            }
        }

        return response()->json([
            'success' => true,
            'attribute' => [
                'id' => $newAttribute->id,
                'name' => $newAttribute->getName(),
            ],
        ]);
    }

    /**
     * Generate code from name (replace spaces with underscores, lowercase)
     * 
     * @param string $name
     * @return string
     */
    private function generateCodeFromName(string $name): string
    {
        $code = strtolower($name);
        $code = preg_replace('/[^a-z0-9_]/', '_', $code);
        $code = preg_replace('/_+/', '_', $code);
        $code = trim($code, '_');
        
        // Ensure uniqueness
        $originalCode = $code;
        $counter = 1;
        while (Attribute::where('code', $code)->exists()) {
            $code = $originalCode . '_' . $counter;
            $counter++;
        }
        
        return $code;
    }
}
