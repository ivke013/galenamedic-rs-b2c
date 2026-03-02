<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * ProductVariant - Varijanta configurable proizvoda
 *
 * Drži SKU, cijenu, zalihu po varijanti. Atribute u product_variant_attribute.
 * Podržava sliku preko Spatie Media Library (kolekcija 'images').
 *
 * @package Modules\Catalog\App\Models
 */
class ProductVariant extends Model implements HasMedia
{
    use InteractsWithMedia;
    protected $table = 'product_variants';

    protected $fillable = [
        'product_id',
        'sku',
        'price',
        'special_price',
        'vat_rate',
        'stock_status',
        'enabled',
        'weight',
        'unit_of_measure_id',
        'short_description',
        'position',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'special_price' => 'decimal:2',
        'vat_rate' => 'integer',
        'enabled' => 'boolean',
        'weight' => 'decimal:2',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function inventoryStocks()
    {
        return $this->hasMany(\Modules\Inventory\App\Models\InventoryStock::class, 'product_variant_id');
    }

    public function unitOfMeasure()
    {
        return $this->belongsTo(\Modules\Core\App\Entities\UnitOfMeasure::class, 'unit_of_measure_id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')->singleFile();
    }

    public function getImageUrl(?string $conversion = ''): ?string
    {
        $media = $this->getFirstMedia('images');
        if (!$media) {
            return null;
        }

        return $conversion && $media->hasGeneratedConversion($conversion)
            ? $media->getUrl($conversion)
            : $media->getUrl();
    }

    public function attributes()
    {
        return $this->belongsToMany(Attribute::class, 'product_variant_attribute')
            ->withPivot('value')
            ->withTimestamps();
    }

    public function getDisplayPrice(): float
    {
        if ($this->special_price && $this->special_price < $this->price) {
            return (float) $this->special_price;
        }
        return (float) $this->price;
    }
}
