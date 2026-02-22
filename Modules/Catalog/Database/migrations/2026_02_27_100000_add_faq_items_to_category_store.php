<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('category_store')) {
            return;
        }
        Schema::table('category_store', function (Blueprint $table) {
            if (!Schema::hasColumn('category_store', 'faq_items')) {
                $table->json('faq_items')->nullable()->after('include_in_sitemap');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('category_store')) {
            return;
        }
        Schema::table('category_store', function (Blueprint $table) {
            if (Schema::hasColumn('category_store', 'faq_items')) {
                $table->dropColumn('faq_items');
            }
        });
    }
};
