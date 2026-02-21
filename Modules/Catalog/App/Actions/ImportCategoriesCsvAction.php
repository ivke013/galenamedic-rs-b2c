<?php

namespace Modules\Catalog\App\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Services\CategoryService;
use Modules\Store\App\Models\Store;

class ImportCategoriesCsvAction
{
    public function __construct(
        protected CategoryService $categoryService,
        protected CreateCategoryAction $createAction
    ) {}

    /**
     * @param  array<string, string>  $mappings  Maps CSV column index (0-based) or header name to field: name, slug, parent_path, enabled, include_in_menu, custom:code
     */
    public function execute(UploadedFile $file, array $mappings, ?int $parentId = null, ?int $storeId = null): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            throw new \RuntimeException('Could not open CSV file');
        }

        $headers = fgetcsv($handle);
        if ($headers === false) {
            fclose($handle);
            throw new \RuntimeException('CSV file is empty');
        }

        $created = 0;
        $errors = [];

        $storeIds = $storeId ? [$storeId] : Store::query()->whereNotNull('root_category_id')->where('is_active', true)->pluck('id')->all();

        try {
            DB::beginTransaction();
            $rowNum = 1;
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                $data = $this->mapRowToData($row, $headers, $mappings);
                if (empty($data['name'])) {
                    continue;
                }

                try {
                    $parentIdResolved = $parentId;
                    if (!empty($data['parent_path'])) {
                        $parentCat = $this->findOrCreateByPath(trim($data['parent_path']), $parentId, $storeIds);
                        $parentIdResolved = $parentCat?->id ?? $parentId;
                    }

                    $category = $this->categoryService->create([
                        'parent_id' => $parentIdResolved,
                        'name' => trim($data['name']),
                    ]);

                    foreach ($storeIds as $sid) {
                        if (!$category->stores()->where('stores.id', $sid)->exists()) {
                            $overrides = [];
                            if (!empty($data['slug'])) {
                                $overrides['slug'] = $this->categoryService->normalizeSlug($data['slug']);
                                $overrides['slug'] = $this->categoryService->ensureUniqueSlugForStore($overrides['slug'], (int) $sid);
                            }
                            if (isset($data['enabled'])) {
                                $overrides['is_active'] = filter_var($data['enabled'], FILTER_VALIDATE_BOOLEAN);
                            }
                            if (isset($data['include_in_menu'])) {
                                $overrides['include_in_menu'] = filter_var($data['include_in_menu'], FILTER_VALIDATE_BOOLEAN);
                            }
                            $this->categoryService->attachToStore($category, (int) $sid, $overrides);
                        }
                    }

                    if (!empty($data['custom_attributes']) && is_array($data['custom_attributes'])) {
                        foreach ($data['custom_attributes'] as $code => $value) {
                            $code = trim((string) $code);
                            if ($code !== '') {
                                $category->customAttributes()->create([
                                    'attribute_code' => $code,
                                    'value' => $value !== null ? (string) $value : null,
                                ]);
                            }
                        }
                    }

                    $created++;
                } catch (\Throwable $e) {
                    $errors[] = "Row {$rowNum}: " . $e->getMessage();
                }
            }
            fclose($handle);
            DB::commit();
        } catch (\Throwable $e) {
            if (is_resource($handle ?? null)) {
                fclose($handle);
            }
            DB::rollBack();
            throw $e;
        }

        return ['created' => $created, 'errors' => $errors];
    }

    /**
     * Map a CSV row to category data using headers and mappings.
     *
     * @param  array<int, string>  $row
     * @param  array<int, string>  $headers
     * @param  array<string, string>  $mappings  header => field (name, slug, parent_path, enabled, include_in_menu, custom:code, skip)
     */
    protected function mapRowToData(array $row, array $headers, array $mappings): array
    {
        $data = [
            'name' => '',
            'slug' => '',
            'parent_path' => '',
            'enabled' => null,
            'include_in_menu' => null,
            'custom_attributes' => [],
        ];

        foreach ($headers as $i => $header) {
            $header = trim((string) $header);
            $value = $row[$i] ?? '';
            $field = $mappings[$header] ?? $mappings[(string) $i] ?? 'skip';

            if ($field === 'skip' || $field === '') {
                continue;
            }

            if (str_starts_with($field, 'custom:')) {
                $code = substr($field, 7);
                if ($code !== '') {
                    $data['custom_attributes'][$code] = $value;
                }
                continue;
            }

            switch ($field) {
                case 'name':
                    $data['name'] = $value;
                    break;
                case 'slug':
                    $data['slug'] = $value;
                    break;
                case 'parent_path':
                    $data['parent_path'] = $value;
                    break;
                case 'enabled':
                    $data['enabled'] = $value;
                    break;
                case 'include_in_menu':
                    $data['include_in_menu'] = $value;
                    break;
            }
        }

        return $data;
    }

    /**
     * Find or create category by path (e.g. "Electronics/Phones").
     * Path segments are category names. Creates missing parents.
     */
    protected function findOrCreateByPath(string $path, ?int $rootParentId, array $storeIds): ?Category
    {
        $path = trim($path, " \t\n\r\0\x0B/");
        if ($path === '') {
            return $rootParentId ? Category::find($rootParentId) : null;
        }

        $segments = array_filter(array_map('trim', explode('/', $path)));
        if (empty($segments)) {
            return $rootParentId ? Category::find($rootParentId) : null;
        }

        $parentId = $rootParentId;
        $category = null;

        foreach ($segments as $name) {
            if ($name === '') {
                continue;
            }

            $query = Category::withoutTrashed()->where('parent_id', $parentId)->where('name', $name);
            $category = $query->first();

            if (!$category) {
                $category = $this->categoryService->create([
                    'parent_id' => $parentId,
                    'name' => $name,
                ]);
                foreach ($storeIds as $sid) {
                    if (!$category->stores()->where('stores.id', $sid)->exists()) {
                        $this->categoryService->attachToStore($category, (int) $sid);
                    }
                }
            }

            $parentId = $category->id;
        }

        return $category;
    }
}
