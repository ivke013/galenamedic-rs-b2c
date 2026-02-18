<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('attributes', function (Blueprint $table) {
            $table->string('code')->unique()->nullable()->after('name'); // API code (space replaced with _)
            $table->boolean('required')->default(false)->after('type'); // Required field (product cannot be saved without this value)
            $table->boolean('system')->default(false)->after('required'); // System attribute (Magento uses internally)
            $table->boolean('visible')->default(true)->after('system'); // Visible in admin form and/or frontend
            $table->string('scope')->default('global')->after('visible'); // Scope: global, store, website
            $table->boolean('searchable')->default(false)->after('scope'); // Participates in product search
            $table->string('default_value')->nullable()->after('searchable'); // Default value if nothing is entered
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attributes', function (Blueprint $table) {
            $table->dropColumn([
                'code',
                'required',
                'system',
                'visible',
                'scope',
                'searchable',
                'default_value'
            ]);
        });
    }
};
