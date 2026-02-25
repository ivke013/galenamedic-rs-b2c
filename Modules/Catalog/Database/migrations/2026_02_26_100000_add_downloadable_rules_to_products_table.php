<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->integer('download_limit')->nullable()->after('type')->comment('Max downloads per purchase, NULL = unlimited');
            $table->integer('download_expires_in_days')->nullable()->after('download_limit')->comment('NULL = never expires');
            $table->boolean('download_requires_login')->default(true)->after('download_expires_in_days');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['download_limit', 'download_expires_in_days', 'download_requires_login']);
        });
    }
};
