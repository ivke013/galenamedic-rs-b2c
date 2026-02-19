<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('enabled')->default(true)->after('status');
            $table->enum('stock_status', ['in_stock', 'out_of_stock', 'backorder'])->default('in_stock')->after('enabled');
            $table->decimal('weight', 8, 2)->nullable()->after('stock_status');
            $table->enum('visibility', ['catalog_search', 'search', 'catalog', 'not_visible'])->default('catalog_search')->after('weight');
            $table->json('short_description')->nullable()->after('description');
            $table->string('country_of_manufacture', 2)->nullable()->after('visibility');
            $table->json('meta_keywords')->nullable()->after('meta_description');
            
            // Add foreign key for country_of_manufacture if countries table exists
            if (Schema::hasTable('countries')) {
                $table->foreign('country_of_manufacture')
                    ->references('code')
                    ->on('countries')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasTable('countries')) {
                $table->dropForeign(['country_of_manufacture']);
            }
            $table->dropColumn([
                'enabled',
                'stock_status',
                'weight',
                'visibility',
                'short_description',
                'country_of_manufacture',
                'meta_keywords',
            ]);
        });
    }
};
