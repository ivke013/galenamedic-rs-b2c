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
        if (Schema::hasColumn('attribute_values', 'value')) {
            // Step 1: Add temporary column
            Schema::table('attribute_values', function (Blueprint $table) {
                $table->string('value_temp')->nullable()->after('value');
            });

            // Step 2: Convert JSON data to string
            $values = DB::table('attribute_values')->get();
            
            foreach ($values as $value) {
                $val = $value->value;
                $newValue = '';
                
                // If it's JSON string, decode it
                if (is_string($val) && (strpos($val, '{') === 0 || strpos($val, '[') === 0)) {
                    $decoded = json_decode($val, true);
                    if (is_array($decoded)) {
                        // Try to get en, sr, or first value
                        $newValue = $decoded['en'] ?? $decoded['sr'] ?? (is_array($decoded) && !empty($decoded) ? reset($decoded) : '');
                    } else {
                        $newValue = $val;
                    }
                } else {
                    // Already a string
                    $newValue = $val ?? '';
                }
                
                DB::table('attribute_values')
                    ->where('id', $value->id)
                    ->update(['value_temp' => $newValue]);
            }

            // Step 3: Drop old column
            Schema::table('attribute_values', function (Blueprint $table) {
                $table->dropColumn('value');
            });

            // Step 4: Rename temp column to value using raw SQL
            DB::statement('ALTER TABLE `attribute_values` CHANGE COLUMN `value_temp` `value` VARCHAR(255)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attribute_values', function (Blueprint $table) {
            // Add temp JSON column
            $table->json('value_json')->nullable()->after('value');
        });

        // Convert string back to JSON format
        $values = DB::table('attribute_values')->get();
        foreach ($values as $value) {
            DB::table('attribute_values')
                ->where('id', $value->id)
                ->update(['value_json' => json_encode(['en' => $value->value])]);
        }

        Schema::table('attribute_values', function (Blueprint $table) {
            $table->dropColumn('value');
        });

        DB::statement('ALTER TABLE `attribute_values` CHANGE COLUMN `value_json` `value` JSON');
    }
};
