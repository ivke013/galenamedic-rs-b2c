<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GlobalSearchController extends Controller
{
    /**
     * Globalna pretraga entiteta – vraća JSON za dropdown.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $q = Str::of($request->input('q', ''))->trim();
        $minLength = (int) config('global-search.min_length', 2);
        $perType = (int) config('global-search.per_type', 5);

        if ($q->length() < $minLength) {
            return response()->json(['results' => []]);
        }

        $term = '%' . $q->toString() . '%';
        $entities = config('global-search.entities', []);
        $results = [];

        foreach ($entities as $typeKey => $config) {
            $modelClass = $config['model'] ?? null;
            if (! $modelClass || ! class_exists($modelClass)) {
                continue;
            }

            $searchColumns = $config['search_columns'] ?? [];
            $titleAttr = $config['title'] ?? 'id';
            $label = $config['label'] ?? $typeKey;
            $urlCallback = $config['url'] ?? null;

            try {
                $query = $modelClass::query();
                $query->where(function ($builder) use ($searchColumns, $term) {
                    foreach ($searchColumns as $col) {
                        $builder->orWhere($col, 'like', $term);
                    }
                });
                $items = $query->limit($perType)->get();
            } catch (\Throwable) {
                continue;
            }

            foreach ($items as $model) {
                $title = $this->resolveTitle($model, $titleAttr);
                $url = $urlCallback && is_callable($urlCallback)
                    ? $urlCallback($model)
                    : $this->defaultUrl($model, $typeKey);

                $results[] = [
                    'type' => $label,
                    'type_key' => $typeKey,
                    'id' => $model->getKey(),
                    'title' => $title,
                    'url' => $url,
                ];
            }
        }

        return response()->json(['results' => $results]);
    }

    protected function resolveTitle(object $model, string $attr): string
    {
        if (method_exists($model, $attr)) {
            return (string) $model->{$attr}();
        }
        $value = $model->{$attr} ?? $model->getKey();
        if (is_array($value)) {
            return $value[app()->getLocale()] ?? (string) json_encode($value);
        }
        return (string) $value;
    }

    protected function defaultUrl(object $model, string $typeKey): string
    {
        return route('dashboard', ['q' => request('q'), 'search_type' => $typeKey, 'search_id' => $model->getKey()]);
    }
}
