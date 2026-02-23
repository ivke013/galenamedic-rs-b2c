<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Osigurava da product description i short_description mogu prihvatiti HTML.
     * MEDIUMTEXT podržava do ~16MB teksta (uključujući HTML tagove).
     */
    public function up(): void
    {
        if (!Schema::hasTable('products')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            if (Schema::hasColumn('products', 'description')) {
                DB::statement('ALTER TABLE `products` MODIFY COLUMN `description` MEDIUMTEXT NULL');
            }
            if (Schema::hasColumn('products', 'short_description')) {
                DB::statement('ALTER TABLE `products` MODIFY COLUMN `short_description` MEDIUMTEXT NULL');
            }
        }
    }

    public function down(): void
    {
        // No rollback - MEDIUMTEXT je validan tip, ostavljamo ga
    }
};
