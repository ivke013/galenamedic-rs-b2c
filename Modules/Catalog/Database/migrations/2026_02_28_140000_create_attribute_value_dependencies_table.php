<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Maps which child attribute values are valid for which parent attribute values.
     * Example: Pakovanje=Tuba -> Boje=[Crvena, Plava]; Pakovanje=Set -> Boje=[Zelena, Zuta]
     */
    public function up(): void
    {
        if (Schema::hasTable('attribute_value_dependencies')) {
            return;
        }

        Schema::create('attribute_value_dependencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_value_id')->constrained('attribute_values')->cascadeOnDelete();
            $table->foreignId('child_value_id')->constrained('attribute_values')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['parent_value_id', 'child_value_id'], 'attr_val_dep_parent_child_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attribute_value_dependencies');
    }
};
