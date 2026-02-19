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
            // Check if name column exists and is JSON, if so, change it first
            if (Schema::hasColumn('attributes', 'name')) {
                // Check column type - if JSON, we need to convert it first
                $columns = DB::select("SHOW COLUMNS FROM `attributes` WHERE Field = 'name'");
                if (!empty($columns) && strpos(strtolower($columns[0]->Type), 'json') !== false) {
                    // Name is JSON, skip adding code after name for now
                    $table->string('code')->unique()->nullable()->after('id'); // API code (space replaced with _)
                } else {
                    // Name is already string
                    $table->string('code')->unique()->nullable()->after('name'); // API code (space replaced with _)
                }
            } else {
                // Name doesn't exist, add after id
                $table->string('code')->unique()->nullable()->after('id'); // API code (space replaced with _)
            }
            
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
