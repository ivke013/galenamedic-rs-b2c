<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Convert JSON translatable columns to plain string columns (single language).
     * Uses raw SQL to avoid renameColumn (requires doctrine/dbal). Preserves column order.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') return;

        $this->dropLeftoverTempColumns();

        $this->convertProducts();
        $this->convertBrands();
        $this->convertCategoryStore();
    }

    protected function dropLeftoverTempColumns(): void
    {
        foreach (['products', 'brands', 'category_store'] as $table) {
            if (!Schema::hasTable($table)) continue;
            foreach (['_c', '_conv_name', '_conv_slug', '_conv_description', '_conv_short_description', '_conv_meta_title', '_conv_meta_description', '_conv_description_above', '_conv_description_below'] as $col) {
                if (Schema::hasColumn($table, $col)) {
                    Schema::table($table, fn ($t) => $t->dropColumn($col));
                }
            }
        }
    }

    protected function convertProducts(): void
    {
        if (!Schema::hasTable('products')) return;

        $conversions = [
            ['name', 'VARCHAR(255)', 'id'],
            ['slug', 'VARCHAR(255)', 'name'],
            ['description', 'MEDIUMTEXT', 'slug'],
            ['short_description', 'MEDIUMTEXT', 'description'],
            ['meta_title', 'VARCHAR(255)', 'brand_id'],
            ['meta_description', 'VARCHAR(500)', 'meta_title'],
        ];

        foreach ($conversions as [$col, $def, $after]) {
            $src = Schema::hasColumn('products', $col) ? $col : (Schema::hasColumn('products', $col . '_new') ? $col . '_new' : null);
            if (!$src) continue;
            $afterCol = Schema::hasColumn('products', $after) ? $after : 'id';
            $tmp = '_conv_' . $col;

            $expr = "IF(JSON_VALID(`{$src}`), COALESCE(JSON_UNQUOTE(JSON_EXTRACT(`{$src}`, '$.en')), JSON_UNQUOTE(JSON_EXTRACT(`{$src}`, '$.sr')), JSON_UNQUOTE(JSON_EXTRACT(`{$src}`, '\$[0]'))), `{$src}`)";
            if (Schema::hasColumn('products', $tmp)) DB::statement("ALTER TABLE `products` DROP COLUMN `{$tmp}`");
            DB::statement("ALTER TABLE `products` ADD COLUMN `{$tmp}` {$def} NULL AFTER `{$afterCol}`");
            DB::statement("UPDATE `products` SET `{$tmp}` = {$expr}");
            Schema::table('products', fn ($t) => $t->dropColumn($src));
            DB::statement("ALTER TABLE `products` CHANGE COLUMN `{$tmp}` `{$col}` {$def} NULL");
        }
    }

    protected function convertBrands(): void
    {
        if (!Schema::hasTable('brands')) return;

        $conversions = [
            ['name', 'VARCHAR(255) NOT NULL', 'id'],
            ['slug', 'VARCHAR(255)', 'name'],
            ['description', 'MEDIUMTEXT', 'slug'],
            ['meta_title', 'VARCHAR(255)', 'logo'],
            ['meta_description', 'VARCHAR(500)', 'meta_title'],
        ];

        foreach ($conversions as [$col, $def, $after]) {
            $src = Schema::hasColumn('brands', $col) ? $col : (Schema::hasColumn('brands', $col . '_new') ? $col . '_new' : null);
            if (!$src) continue;
            $afterCol = Schema::hasColumn('brands', $after) ? $after : 'id';
            $tmp = '_conv_' . $col;

            $expr = "IF(JSON_VALID(`{$src}`), COALESCE(JSON_UNQUOTE(JSON_EXTRACT(`{$src}`, '$.en')), JSON_UNQUOTE(JSON_EXTRACT(`{$src}`, '$.sr')), JSON_UNQUOTE(JSON_EXTRACT(`{$src}`, '\$[0]'))), `{$src}`)";
            if (Schema::hasColumn('brands', $tmp)) DB::statement("ALTER TABLE `brands` DROP COLUMN `{$tmp}`");
            DB::statement("ALTER TABLE `brands` ADD COLUMN `{$tmp}` {$def} AFTER `{$afterCol}`");
            DB::statement("UPDATE `brands` SET `{$tmp}` = {$expr}");
            Schema::table('brands', fn ($t) => $t->dropColumn($src));
            DB::statement("ALTER TABLE `brands` CHANGE COLUMN `{$tmp}` `{$col}` {$def}");
        }
    }

    protected function convertCategoryStore(): void
    {
        if (!Schema::hasTable('category_store')) return;

        $conversions = [
            ['meta_title', 'VARCHAR(255)', 'slug'],
            ['meta_description', 'VARCHAR(500)', 'meta_title'],
            ['description_above', 'MEDIUMTEXT', 'meta_description'],
            ['description_below', 'MEDIUMTEXT', 'description_above'],
        ];

        foreach ($conversions as [$col, $def, $after]) {
            $src = Schema::hasColumn('category_store', $col) ? $col : (Schema::hasColumn('category_store', $col . '_new') ? $col . '_new' : null);
            if (!$src) continue;
            $afterCol = Schema::hasColumn('category_store', $after) ? $after : 'slug';
            $tmp = '_conv_' . $col;

            $expr = "IF(JSON_VALID(`{$src}`), COALESCE(JSON_UNQUOTE(JSON_EXTRACT(`{$src}`, '$.en')), JSON_UNQUOTE(JSON_EXTRACT(`{$src}`, '$.sr')), JSON_UNQUOTE(JSON_EXTRACT(`{$src}`, '\$[0]'))), `{$src}`)";
            if (Schema::hasColumn('category_store', $tmp)) DB::statement("ALTER TABLE `category_store` DROP COLUMN `{$tmp}`");
            DB::statement("ALTER TABLE `category_store` ADD COLUMN `{$tmp}` {$def} NULL AFTER `{$afterCol}`");
            DB::statement("UPDATE `category_store` SET `{$tmp}` = {$expr}");
            Schema::table('category_store', fn ($t) => $t->dropColumn($src));
            DB::statement("ALTER TABLE `category_store` CHANGE COLUMN `{$tmp}` `{$col}` {$def} NULL");
        }
    }

    public function down(): void
    {
        $locale = config('app.fallback_locale', 'en');
        foreach (['products', 'brands'] as $table) {
            if (!Schema::hasTable($table)) continue;
            $cols = $table === 'products'
                ? ['name', 'slug', 'description', 'short_description', 'meta_title', 'meta_description']
                : ['name', 'slug', 'description', 'meta_title', 'meta_description'];
            foreach ($cols as $col) {
                if (Schema::hasColumn($table, $col)) {
                    DB::statement("ALTER TABLE `{$table}` ADD COLUMN `_j` JSON NULL");
                    DB::table($table)->orderBy('id')->chunk(100, fn ($rows) => collect($rows)->each(function ($r) use ($table, $col, $locale) {
                        $v = $r->{$col};
                        DB::table($table)->where('id', $r->id)->update(['_j' => $v ? json_encode([$locale => $v]) : null]);
                    }));
                    DB::statement("ALTER TABLE `{$table}` DROP COLUMN `{$col}`");
                    DB::statement("ALTER TABLE `{$table}` CHANGE COLUMN `_j` `{$col}` JSON NULL");
                }
            }
        }
        if (Schema::hasTable('category_store')) {
            foreach (['meta_title', 'meta_description', 'description_above', 'description_below'] as $col) {
                if (Schema::hasColumn('category_store', $col)) {
                    DB::statement("ALTER TABLE `category_store` ADD COLUMN `_j` JSON NULL");
                    DB::table('category_store')->orderBy('id')->chunk(100, fn ($rows) => collect($rows)->each(function ($r) use ($col, $locale) {
                        $v = $r->{$col};
                        DB::table('category_store')->where('id', $r->id)->update(['_j' => $v ? json_encode([$locale => $v]) : null]);
                    }));
                    DB::statement("ALTER TABLE `category_store` DROP COLUMN `{$col}`");
                    DB::statement("ALTER TABLE `category_store` CHANGE COLUMN `_j` `{$col}` JSON NULL");
                }
            }
        }
    }
};
