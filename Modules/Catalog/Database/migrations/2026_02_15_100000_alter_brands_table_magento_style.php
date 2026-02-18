<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            if (!Schema::hasColumn('brands', 'description')) {
                $table->json('description')->nullable()->after('slug');
            }
            if (!Schema::hasColumn('brands', 'logo')) {
                $table->string('logo')->nullable()->after('slug');
            }
            if (!Schema::hasColumn('brands', 'meta_title')) {
                $table->json('meta_title')->nullable()->after('logo');
            }
            if (!Schema::hasColumn('brands', 'meta_description')) {
                $table->json('meta_description')->nullable()->after('meta_title');
            }
            if (!Schema::hasColumn('brands', 'seo_data')) {
                $table->json('seo_data')->nullable()->after('meta_description');
            }
            if (!Schema::hasColumn('brands', 'status')) {
                $table->string('status', 20)->default('active')->after('seo_data');
            }
        });
    }

    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            foreach (['description', 'logo', 'meta_title', 'meta_description', 'seo_data', 'status'] as $col) {
                if (Schema::hasColumn('brands', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
