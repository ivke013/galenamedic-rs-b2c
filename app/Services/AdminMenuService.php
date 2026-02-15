<?php

namespace App\Services;

use Illuminate\Support\Facades\Gate;

class AdminMenuService
{
    protected array $items = [];

    /** @param string|array $permission Single permission or ['any' => ['perm1','perm2']] */
    public function add(string $label, string $url, string|array|null $permission = null, ?string $icon = null, int $order = 0, array $children = []): self
    {
        $this->items[] = [
            'label' => $label,
            'url' => $url,
            'permission' => $permission,
            'icon' => $icon,
            'order' => $order,
            'children' => $children,
            'active' => fn () => str_starts_with(request()->path(), ltrim(parse_url($url, PHP_URL_PATH) ?: $url, '/')),
        ];
        return $this;
    }

    /** @param string|array $permission Single permission or ['any' => ['perm1','perm2']] for canany */
    public function addGroup(string $label, array $children, string|array|null $permission = null, ?string $icon = null, int $order = 0): self
    {
        $firstUrl = $children[0]['url'] ?? '#';
        $this->items[] = [
            'label' => $label,
            'url' => $firstUrl,
            'permission' => $permission,
            'icon' => $icon,
            'order' => $order,
            'children' => $children,
            'is_group' => true,
            'active' => fn () => collect($children)->contains(fn ($c) => str_starts_with(request()->path(), ltrim(parse_url($c['url'] ?? '', PHP_URL_PATH) ?: '', '/'))),
        ];
        return $this;
    }

    protected function checkPermission(string|array|null $permission): bool
    {
        if (!$permission) {
            return true;
        }
        if (is_string($permission)) {
            return Gate::allows($permission);
        }
        if (isset($permission['any']) && is_array($permission['any'])) {
            return collect($permission['any'])->contains(fn ($p) => Gate::allows($p));
        }
        return true;
    }

    public function getItems(): array
    {
        $items = collect($this->items)
            ->filter(function ($item) {
                if (!$this->checkPermission($item['permission'] ?? null)) {
                    return false;
                }
                if (!empty($item['children'])) {
                    $item['children'] = collect($item['children'])
                        ->filter(fn ($c) => $this->checkPermission($c['permission'] ?? null))
                        ->values()
                        ->all();
                    return !empty($item['children']);
                }
                return true;
            })
            ->sortBy('order')
            ->values()
            ->all();

        return $items;
    }
}
