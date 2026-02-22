<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            $table->decimal('price_new', 10, 2)->default(0);
            $table->decimal('special_price_new', 10, 2)->nullable();
        });

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'sqlite') {
            DB::table('products')->update([
                'price_new' => DB::raw('CAST(price AS REAL) / 100'),
            ]);
            DB::table('products')->whereNotNull('special_price')->update([
                'special_price_new' => DB::raw('CAST(special_price AS REAL) / 100'),
            ]);
        } else {
            DB::table('products')->update([
                'price_new' => DB::raw('price / 100'),
                'special_price_new' => DB::raw('CASE WHEN special_price IS NOT NULL THEN special_price / 100 ELSE NULL END'),
            ]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['price', 'special_price']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->default(0)->after('sku');
            $table->decimal('special_price', 10, 2)->nullable()->after('price');
        });

        DB::table('products')->update([
            'price' => DB::raw('price_new'),
            'special_price' => DB::raw('special_price_new'),
        ]);

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['price_new', 'special_price_new']);
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('price_int')->default(0);
            $table->unsignedBigInteger('special_price_int')->nullable();
        });

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'sqlite') {
            DB::table('products')->update([
                'price_int' => DB::raw('CAST(ROUND(price * 100) AS INTEGER)'),
            ]);
            DB::table('products')->whereNotNull('special_price')->update([
                'special_price_int' => DB::raw('CAST(ROUND(special_price * 100) AS INTEGER)'),
            ]);
        } else {
            DB::table('products')->update([
                'price_int' => DB::raw('ROUND(price * 100)'),
                'special_price_int' => DB::raw('CASE WHEN special_price IS NOT NULL THEN ROUND(special_price * 100) ELSE NULL END'),
            ]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['price', 'special_price']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('price')->default(0)->after('sku');
            $table->unsignedBigInteger('special_price')->nullable()->after('price');
        });

        DB::table('products')->update([
            'price' => DB::raw('price_int'),
            'special_price' => DB::raw('special_price_int'),
        ]);

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['price_int', 'special_price_int']);
        });
    }
};
