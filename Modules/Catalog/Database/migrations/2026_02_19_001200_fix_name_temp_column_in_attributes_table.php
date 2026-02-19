<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Check if name_temp exists and name doesn't
        if (Schema::hasColumn('attributes', 'name_temp') && !Schema::hasColumn('attributes', 'name')) {
            DB::statement('ALTER TABLE `attributes` CHANGE COLUMN `name_temp` `name` VARCHAR(255)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // If name exists, rename it back to name_temp
        if (Schema::hasColumn('attributes', 'name') && !Schema::hasColumn('attributes', 'name_temp')) {
            DB::statement('ALTER TABLE `attributes` CHANGE COLUMN `name` `name_temp` VARCHAR(255)');
        }
    }
};
