<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->after('brand_id')->constrained()->nullOnDelete();
            $table->string('supplier_sku', 100)->nullable()->after('supplier_id');
            $table->string('supplier_product_url', 1000)->nullable()->after('supplier_sku');
            $table->decimal('supplier_price', 10, 2)->nullable()->after('supplier_product_url');
            $table->timestamp('supplier_price_updated_at')->nullable()->after('supplier_price');
            $table->timestamp('supplier_last_scraped_at')->nullable()->after('supplier_price_updated_at');
            $table->string('source', 50)->nullable()->after('supplier_last_scraped_at'); // manual, scraping, csv, api
            $table->string('manufacturer_code', 100)->nullable()->after('source');
            $table->string('manufacturer_product_name', 255)->nullable()->after('manufacturer_code');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
            $table->dropColumn([
                'supplier_sku',
                'supplier_product_url',
                'supplier_price',
                'supplier_price_updated_at',
                'supplier_last_scraped_at',
                'source',
                'manufacturer_code',
                'manufacturer_product_name',
            ]);
        });
    }
};
