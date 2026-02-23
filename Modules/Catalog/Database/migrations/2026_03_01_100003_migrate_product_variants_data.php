<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Migrate existing variant products (children) from products to product_variants.
     * Keeps legacy rows in products for backward compatibility with existing order_items.
     */
    public function up(): void
    {
        $variants = DB::table('products')
            ->whereNotNull('parent_id')
            ->orderBy('id')
            ->get();

        $position = 0;
        foreach ($variants as $v) {
            $id = DB::table('product_variants')->insertGetId([
                'product_id' => $v->parent_id,
                'sku' => $v->sku,
                'price' => $v->price ?? 0,
                'special_price' => $v->special_price ?? null,
                'vat_rate' => $v->vat_rate ?? 20,
                'stock_status' => $v->stock_status ?? 'in_stock',
                'enabled' => (bool) ($v->enabled ?? true),
                'weight' => $v->weight ?? null,
                'position' => $position++,
                'legacy_product_id' => $v->id,
                'created_at' => $v->created_at ?? now(),
                'updated_at' => $v->updated_at ?? now(),
            ]);

            $attrs = DB::table('product_attribute')->where('product_id', $v->id)->get();
            foreach ($attrs as $a) {
                DB::table('product_variant_attribute')->insert([
                    'product_variant_id' => $id,
                    'attribute_id' => $a->attribute_id,
                    'value' => $a->value,
                    'created_at' => $a->created_at ?? now(),
                    'updated_at' => $a->updated_at ?? now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('product_variant_attribute')->truncate();
        DB::table('product_variants')->truncate();
    }
};
