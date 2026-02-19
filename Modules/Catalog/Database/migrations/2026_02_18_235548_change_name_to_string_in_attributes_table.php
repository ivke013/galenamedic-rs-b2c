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
        if (Schema::hasColumn('attributes', 'name')) {
            // Step 1: Add temporary column
            Schema::table('attributes', function (Blueprint $table) {
                $table->string('name_temp')->nullable()->after('name');
            });

            // Step 2: Convert JSON data to string
            $attributes = DB::table('attributes')->get();
            
            foreach ($attributes as $attribute) {
                $name = $attribute->name;
                $newName = '';
                
                // If it's JSON string, decode it
                if (is_string($name) && (strpos($name, '{') === 0 || strpos($name, '[') === 0)) {
                    $decoded = json_decode($name, true);
                    if (is_array($decoded)) {
                        // Try to get en, sr, or first value
                        $newName = $decoded['en'] ?? $decoded['sr'] ?? (is_array($decoded) && !empty($decoded) ? reset($decoded) : '');
                    } else {
                        $newName = $name;
                    }
                } else {
                    // Already a string
                    $newName = $name ?? '';
                }
                
                DB::table('attributes')
                    ->where('id', $attribute->id)
                    ->update(['name_temp' => $newName]);
            }

            // Step 3: Drop old column
            Schema::table('attributes', function (Blueprint $table) {
                $table->dropColumn('name');
            });

            // Step 4: Rename temp column to name using raw SQL
            DB::statement('ALTER TABLE `attributes` CHANGE COLUMN `name_temp` `name` VARCHAR(255)');
        } elseif (Schema::hasColumn('attributes', 'name_temp')) {
            // If name_temp exists but name doesn't, just rename it
            DB::statement('ALTER TABLE `attributes` CHANGE COLUMN `name_temp` `name` VARCHAR(255)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attributes', function (Blueprint $table) {
            // Add temp JSON column
            $table->json('name_json')->nullable()->after('name');
        });

        // Convert string back to JSON format
        $attributes = DB::table('attributes')->get();
        foreach ($attributes as $attribute) {
            DB::table('attributes')
                ->where('id', $attribute->id)
                ->update(['name_json' => json_encode(['en' => $attribute->name])]);
        }

        Schema::table('attributes', function (Blueprint $table) {
            $table->dropColumn('name');
        });

        DB::statement('ALTER TABLE `attributes` CHANGE COLUMN `name_json` `name` JSON');
    }
};
