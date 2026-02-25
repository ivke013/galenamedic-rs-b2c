<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\App\Models\Attribute;
use Modules\Catalog\App\Models\AttributeValue;
use Modules\Catalog\App\Models\AttributeValueDependency;

class AttributeValueDependencyController extends Controller
{
    /**
     * List all attribute value dependencies (parent value → child value).
     * Used for configurable product variations: when parent has value X, only linked child values are allowed.
     */
    public function index(): View
    {
        if (!\Schema::hasTable('attribute_value_dependencies')) {
            return view('catalog::attributes.value-dependencies-index', [
                'dependencies' => collect(),
                'selectAttributes' => Attribute::where('type', 'select')->orderBy('name')->get(),
            ]);
        }

        $dependencies = AttributeValueDependency::query()
            ->with(['parentValue.attribute', 'childValue.attribute'])
            ->orderBy('id')
            ->get();

        $selectAttributes = Attribute::where('type', 'select')->orderBy('name')->get();

        return view('catalog::attributes.value-dependencies-index', [
            'dependencies' => $dependencies,
            'selectAttributes' => $selectAttributes,
        ]);
    }

    /**
     * Store a new dependency (parent_value_id → child_value_id).
     */
    public function store(Request $request): JsonResponse
    {
        if (!\Schema::hasTable('attribute_value_dependencies')) {
            return response()->json(['success' => false, 'message' => 'Table not available'], 400);
        }

        $validated = $request->validate([
            'parent_value_id' => 'required|integer|exists:attribute_values,id',
            'child_value_id'  => 'required|integer|exists:attribute_values,id',
        ]);

        $parentValueId = (int) $validated['parent_value_id'];
        $childValueId  = (int) $validated['child_value_id'];

        if ($parentValueId === $childValueId) {
            return response()->json(['success' => false, 'message' => 'Parent and child value must be different.'], 422);
        }

        $parentValue = AttributeValue::with('attribute')->findOrFail($parentValueId);
        $childValue  = AttributeValue::with('attribute')->findOrFail($childValueId);

        if ($parentValue->attribute_id === $childValue->attribute_id) {
            return response()->json(['success' => false, 'message' => 'Parent and child must belong to different attributes.'], 422);
        }

        $exists = AttributeValueDependency::where('parent_value_id', $parentValueId)
            ->where('child_value_id', $childValueId)
            ->exists();

        if ($exists) {
            return response()->json(['success' => false, 'message' => 'This dependency already exists.'], 422);
        }

        AttributeValueDependency::create([
            'parent_value_id' => $parentValueId,
            'child_value_id'  => $childValueId,
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Delete a dependency.
     */
    public function destroy(int $id): JsonResponse
    {
        if (!\Schema::hasTable('attribute_value_dependencies')) {
            return response()->json(['success' => false], 400);
        }
        $dep = AttributeValueDependency::findOrFail($id);
        $dep->delete();
        return response()->json(['success' => true]);
    }

    /**
     * Get values for an attribute (for dropdowns). AJAX.
     */
    public function valuesByAttribute(Attribute $attribute): JsonResponse
    {
        $values = $attribute->values()->orderBy('sort_order')->orderBy('id')->get();
        $data = $values->map(fn ($v) => [
            'id' => $v->id,
            'value' => $v->getValue(),
        ]);
        return response()->json(['values' => $data]);
    }
}
