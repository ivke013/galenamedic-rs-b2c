<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reorder columns to proper logical position (name, slug, description first).
     * Fixes the convert_json migration which left columns at end of table.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') return;

        // Fix leftover _new columns if convert migration ran with old code
        $this->fixLeftoverTempColumns();

        if (Schema::hasTable('products')) $this->reorderProductColumns();

        // --- Brands ---
        if (Schema::hasTable('brands')) {
            $this->reorderBrandColumns();
        }

        // --- Category_store ---
        if (Schema::hasTable('category_store')) {
            $this->reorderCategoryStoreColumns();
        }
    }

    protected function fixLeftoverTempColumns(): void
    {
        $fixes = [
            'products' => ['name_new' => 'VARCHAR(255) NULL', 'slug_new' => 'VARCHAR(255) NULL', 'description_new' => 'MEDIUMTEXT NULL', 'short_description_new' => 'MEDIUMTEXT NULL', 'meta_title_new' => 'VARCHAR(255) NULL', 'meta_description_new' => 'VARCHAR(500) NULL'],
            'brands' => ['name_new' => 'VARCHAR(255) NOT NULL', 'slug_new' => 'VARCHAR(255) NULL', 'description_new' => 'MEDIUMTEXT NULL', 'meta_title_new' => 'VARCHAR(255) NULL', 'meta_description_new' => 'VARCHAR(500) NULL'],
            'category_store' => ['meta_title_new' => 'VARCHAR(255) NULL', 'meta_description_new' => 'VARCHAR(500) NULL', 'description_above_new' => 'MEDIUMTEXT NULL', 'description_below_new' => 'MEDIUMTEXT NULL'],
        ];
        foreach ($fixes as $table => $cols) {
            if (!Schema::hasTable($table)) continue;
            foreach ($cols as $from => $def) {
                $to = str_replace('_new', '', $from);
                if (Schema::hasColumn($table, $from) && !Schema::hasColumn($table, $to)) {
                    DB::statement("ALTER TABLE `{$table}` CHANGE COLUMN `{$from}` `{$to}` {$def}");
                }
            }
        }
    }

    protected function reorderProductColumns(): void
    {
        $cols = [
            ['name' => 'name', 'def' => 'VARCHAR(255) NULL', 'after' => 'id'],
            ['name' => 'slug', 'def' => 'VARCHAR(255) NULL', 'after' => 'name'],
            ['name' => 'description', 'def' => 'MEDIUMTEXT NULL', 'after' => 'slug'],
            ['name' => 'short_description', 'def' => 'MEDIUMTEXT NULL', 'after' => 'description'],
            ['name' => 'meta_title', 'def' => 'VARCHAR(255) NULL', 'after' => 'brand_id'],
            ['name' => 'meta_description', 'def' => 'VARCHAR(500) NULL', 'after' => 'meta_title'],
        ];
        foreach ($cols as $c) {
            if (Schema::hasColumn('products', $c['name'])) {
                DB::statement("ALTER TABLE `products` MODIFY COLUMN `{$c['name']}` {$c['def']} AFTER `{$c['after']}`");
            }
        }
    }

    protected function reorderBrandColumns(): void
    {
        $cols = [
            ['name' => 'name', 'def' => 'VARCHAR(255) NOT NULL', 'after' => 'id'],
            ['name' => 'slug', 'def' => 'VARCHAR(255) NULL', 'after' => 'name'],
            ['name' => 'description', 'def' => 'MEDIUMTEXT NULL', 'after' => 'slug'],
            ['name' => 'meta_title', 'def' => 'VARCHAR(255) NULL', 'after' => 'logo'],
            ['name' => 'meta_description', 'def' => 'VARCHAR(500) NULL', 'after' => 'meta_title'],
        ];
        foreach ($cols as $c) {
            if (Schema::hasColumn('brands', $c['name'])) {
                DB::statement("ALTER TABLE `brands` MODIFY COLUMN `{$c['name']}` {$c['def']} AFTER `{$c['after']}`");
            }
        }
    }

    protected function reorderCategoryStoreColumns(): void
    {
        // meta_title, meta_description, description_above, description_below after slug
        $cols = [
            ['name' => 'meta_title', 'def' => 'VARCHAR(255) NULL', 'after' => 'slug'],
            ['name' => 'meta_description', 'def' => 'VARCHAR(500) NULL', 'after' => 'meta_title'],
            ['name' => 'description_above', 'def' => 'MEDIUMTEXT NULL', 'after' => 'meta_description'],
            ['name' => 'description_below', 'def' => 'MEDIUMTEXT NULL', 'after' => 'description_above'],
        ];
        foreach ($cols as $c) {
            if (Schema::hasColumn('category_store', $c['name'])) {
                DB::statement("ALTER TABLE `category_store` MODIFY COLUMN `{$c['name']}` {$c['def']} AFTER `{$c['after']}`");
            }
        }
    }

    public function down(): void
    {
        // Reorder has no meaningful down - column order is cosmetic
    }
};
