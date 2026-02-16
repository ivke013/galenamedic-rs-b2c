<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('category_store') || !Schema::hasTable('stores')) {
            return;
        }

        $storeIds = DB::table('stores')->where('is_active', true)->pluck('id');
        if ($storeIds->isEmpty()) {
            $storeIds = DB::table('stores')->pluck('id');
        }

        $categories = DB::table('categories')->get();
        foreach ($categories as $cat) {
            foreach ($storeIds as $storeId) {
                DB::table('category_store')->insert([
                    'category_id' => $cat->id,
                    'store_id' => $storeId,
                    'is_active' => $cat->enabled ?? true,
                    'include_in_menu' => $cat->include_in_menu ?? true,
                    'slug' => $cat->slug,
                    'meta_title' => $cat->meta_title,
                    'meta_description' => $cat->meta_description,
                    'description_above' => $cat->description_above,
                    'description_below' => $cat->description_below,
                    'position' => $cat->position ?? 0,
                    'display_mode' => $cat->display_mode ?? 'products_and_page',
                    'sort_by' => $cat->sort_by ?? 'position',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn([
                'slug', 'enabled', 'include_in_menu', 'description_above', 'description_below',
                'display_mode', 'sort_by', 'meta_title', 'meta_description', 'position',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('name');
            $table->boolean('enabled')->default(true)->after('slug');
            $table->boolean('include_in_menu')->default(true)->after('enabled');
            $table->json('description_above')->nullable()->after('image_path');
            $table->json('description_below')->nullable()->after('description_above');
            $table->string('display_mode')->default('products_and_page')->after('description_below');
            $table->string('sort_by')->default('position')->after('display_mode');
            $table->json('meta_title')->nullable()->after('sort_by');
            $table->json('meta_description')->nullable()->after('meta_title');
            $table->unsignedInteger('position')->default(0)->after('meta_description');
        });

        // Restore from first store pivot row per category
        if (Schema::hasTable('category_store')) {
            $rows = DB::table('category_store')
                ->select('category_id', 'slug', 'is_active', 'include_in_menu', 'description_above', 'description_below', 'display_mode', 'sort_by', 'meta_title', 'meta_description', 'position')
                ->orderBy('store_id')
                ->get()
                ->unique('category_id');
            foreach ($rows as $row) {
                DB::table('categories')->where('id', $row->category_id)->update([
                    'slug' => $row->slug,
                    'enabled' => $row->is_active,
                    'include_in_menu' => $row->include_in_menu,
                    'description_above' => $row->description_above,
                    'description_below' => $row->description_below,
                    'display_mode' => $row->display_mode,
                    'sort_by' => $row->sort_by,
                    'meta_title' => $row->meta_title,
                    'meta_description' => $row->meta_description,
                    'position' => $row->position,
                ]);
            }
        }
    }
};
