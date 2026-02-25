<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_bundle_options', function (Blueprint $table) {
            $table->json('description')->nullable()->after('title')->comment('Translatable short description for storefront');
        });
    }

    public function down(): void
    {
        Schema::table('product_bundle_options', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
