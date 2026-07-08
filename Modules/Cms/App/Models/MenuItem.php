<?php

namespace Modules\Cms\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    public const TYPE_CMS_PAGE = 'cms_page';

    public const TYPE_CATEGORY = 'category';

    public const TYPE_PRODUCT = 'product';

    public const TYPE_CUSTOM = 'custom';

    public const TYPE_GROUP_TITLE = 'group_title';

    protected $table = 'cms_menu_items';

    protected $fillable = [
        'cms_menu_id',
        'parent_id',
        'sort_order',
        'type',
        'label',
        'url',
        'entity_id',
        'entity_type',
        'open_in_new_tab',
        'icon_class',
        'dont_link',
        'dont_show_link',
        'dont_show_link_mobile',
        'menu_type',
        'popup_position',
        'popup_columns',
        'popup_max_width',
        'background_image',
        'css_class',
        'html_id',
        'title_attr',
        'description',
        'tip_label',
        'tip_text_color',
        'tip_bg_color',
    ];

    protected $casts = [
        'open_in_new_tab' => 'boolean',
        'dont_link' => 'boolean',
        'dont_show_link' => 'boolean',
        'dont_show_link_mobile' => 'boolean',
    ];

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'cms_menu_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id')->orderBy('sort_order');
    }

    public function resolveUrl(): ?string
    {
        return app(\Modules\Cms\App\Services\MenuService::class)->resolveItemUrl($this);
    }
}
