<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_downloadable_links', function (Blueprint $table) {
            $table->string('link_type', 10)->default('file')->after('product_id')->comment('file = storage path, url = external URL');
            $table->string('label', 255)->nullable()->after('title')->comment('Display label e.g. Uputstvo.pdf');
        });
    }

    public function down(): void
    {
        Schema::table('product_downloadable_links', function (Blueprint $table) {
            $table->dropColumn(['link_type', 'label']);
        });
    }
};
